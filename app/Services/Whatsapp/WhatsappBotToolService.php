<?php

namespace App\Services\Whatsapp;

use App\Constants\TenantIntegrationConstant;
use App\Constants\TenantSettingConstant;
use App\Constants\WhatsappBotConstant;
use App\Constants\WhatsappConversationConstant;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\WhatsappConversation;
use App\Repositories\TenantIntegration\TenantIntegrationRepository;
use App\Repositories\WhatsappBot\WhatsappBotRepository;
use Exception;

class WhatsappBotToolService
{
    const string TOOL_SEARCH_PRODUCTS = 'search_products';
    const string TOOL_DELIVERY_INFO = 'get_delivery_info';
    const string TOOL_MY_ORDERS = 'get_my_orders';
    const string TOOL_HANDOFF = 'handoff_to_staff';

    protected WhatsappBotRepository $whatsappBotRepository;
    protected TenantIntegrationRepository $tenantIntegrationRepository;

    /**
     * @param WhatsappBotRepository $whatsappBotRepository
     * @param TenantIntegrationRepository $tenantIntegrationRepository
     */
    public function __construct(
        WhatsappBotRepository       $whatsappBotRepository,
        TenantIntegrationRepository $tenantIntegrationRepository
    )
    {
        $this->whatsappBotRepository = $whatsappBotRepository;
        $this->tenantIntegrationRepository = $tenantIntegrationRepository;
    }

    /**
     *
     * Summary: The tool definitions sent to Claude, always in the same order so they stay cached
     *
     * @return array<int, array<string, mixed>>
     */
    public function definitions(): array
    {
        return [
            [
                'name' => self::TOOL_SEARCH_PRODUCTS,
                'description' => 'Search the business\'s products. Returns matching products with their selling '
                    . 'price, whether they are in stock now, and whether they are made to order. Use English '
                    . 'product words (e.g. "pouch", "mug", "key tag", "red tote bag").',
                'strict' => true,
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'query' => [
                            'type' => 'string',
                            'description' => 'Product words in English, e.g. "pouch" or "canvas tote bag".',
                        ],
                    ],
                    'required' => ['query'],
                    'additionalProperties' => false,
                ],
            ],
            [
                'name' => self::TOOL_DELIVERY_INFO,
                'description' => 'Get the delivery methods and the courier delivery fee rates of the business.',
                'strict' => true,
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object)[],
                    'required' => [],
                    'additionalProperties' => false,
                ],
            ],
            [
                'name' => self::TOOL_MY_ORDERS,
                'description' => 'Get the latest orders placed by the customer with the WhatsApp number of this '
                    . 'chat: status, items, total, amount paid, delivery date and courier tracking number.',
                'strict' => true,
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => (object)[],
                    'required' => [],
                    'additionalProperties' => false,
                ],
            ],
            [
                'name' => self::TOOL_HANDOFF,
                'description' => 'Pass this chat to the business\'s staff, who will reply themselves. The bot '
                    . 'stops answering this chat after this.',
                'strict' => true,
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => [
                        'reason' => [
                            'type' => 'string',
                            'enum' => WhatsappConversationConstant::BOT_HANDOFF_REASONS,
                            'description' => 'order: wants to place an order. artwork_pricing: custom or '
                                . 'printed work to price. quotation, sample, bulk_order, payment (slip or '
                                . 'payment question), complaint, wants_human: asked for a person. other: '
                                . 'anything else you can\'t answer.',
                        ],
                        'summary' => [
                            'type' => 'string',
                            'description' => 'For staff who haven\'t read the chat: what the customer wants, '
                                . 'products and quantities, and what they sent (artwork, slip). Write it in '
                                . 'English, in 1 to 4 sentences.',
                        ],
                    ],
                    'required' => ['reason', 'summary'],
                    'additionalProperties' => false,
                ],
            ],
        ];
    }

    /**
     *
     * Summary: Run a tool for a chat. Returns the result for Claude, and the hand-over when the
     * tool was handoff_to_staff
     *
     * @param string $name
     * @param array $input
     * @param WhatsappConversation $conversation
     * @return array{content: string, is_error: bool, handoff: array{reason: string, summary: string}|null}
     * @throws Exception
     */
    public function run(string $name, array $input, WhatsappConversation $conversation): array
    {
        $handoff = null;

        $result = match ($name) {
            self::TOOL_SEARCH_PRODUCTS => $this->searchProducts($conversation->tenant_id, (string)($input['query'] ?? '')),
            self::TOOL_DELIVERY_INFO => $this->deliveryInfo($conversation),
            self::TOOL_MY_ORDERS => $this->myOrders($conversation),
            self::TOOL_HANDOFF => $this->handoff($input, $handoff),
            default => null,
        };

        if ($result === null) {
            return [
                'content' => 'Unknown tool.',
                'is_error' => true,
                'handoff' => null,
            ];
        }

        return [
            'content' => json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'is_error' => false,
            'handoff' => $handoff,
        ];
    }

    /**
     *
     * Summary: Active products matching the words: all of them, or else any of them
     *
     * @param int $tenantId
     * @param string $query
     * @return array
     * @throws Exception
     */
    private function searchProducts(int $tenantId, string $query): array
    {
        $words = array_slice(array_values(array_filter(
            preg_split('/[\s,]+/u', mb_strtolower(trim($query))) ?: [],
            fn($word) => mb_strlen($word) >= 2
        )), 0, 6);

        if ($words === []) {
            return ['results' => [], 'note' => 'Give a product word to search for.'];
        }

        $variants = $this->whatsappBotRepository->searchVariants(
            $tenantId,
            $words,
            true,
            WhatsappBotConstant::PRODUCT_SEARCH_LIMIT
        );

        if ($variants->isEmpty() && count($words) > 1) {
            $variants = $this->whatsappBotRepository->searchVariants(
                $tenantId,
                $words,
                false,
                WhatsappBotConstant::PRODUCT_SEARCH_LIMIT
            );
        }

        if ($variants->isEmpty()) {
            return [
                'results' => [],
                'note' => 'No products matched. Try another word; if it still isn\'t found, the team can confirm.',
            ];
        }

        return [
            'results' => $variants->map(fn(ProductVariant $variant) => [
                'product' => $variant->product?->name,
                'option' => $variant->name ?: null,
                'sku' => $variant->sku,
                'category' => $variant->product?->category?->name,
                'price' => (float)$variant->selling_price,
                'was_price' => $variant->compare_at_price !== null ? (float)$variant->compare_at_price : null,
                'in_stock' => (float)$variant->stock_quantity > 0,
                'made_to_order' => (bool)$variant->product?->is_manufacturable,
                'description' => $variant->product?->description
                    ? mb_substr($variant->product->description, 0, 300)
                    : null,
            ])->all(),
            'note' => 'Prices are in Sri Lankan rupees, for one piece, before any printing or customisation.',
        ];
    }

    /**
     *
     * Summary: The courier fee rates (from the business's Fardar integration, or the defaults) and pickup
     *
     * @param WhatsappConversation $conversation
     * @return array
     * @throws Exception
     */
    private function deliveryInfo(WhatsappConversation $conversation): array
    {
        $settings = $this->tenantIntegrationRepository->findActiveByProvider(
            $conversation->tenant_id,
            TenantIntegrationConstant::PROVIDER_FARDAR
        )?->settings ?? [];

        $fee = fn($value, float $default) => $value === null || $value === '' ? $default : round((float)$value, 2);
        $tenant = $conversation->tenant;

        return [
            'courier' => [
                'description' => 'Island-wide courier delivery. The fee depends on the parcel weight: the '
                    . 'first kg, then each started kg after it. Cash on delivery is collected by the courier.',
                'first_kg_fee' => $fee($settings['first_kg_fee'] ?? null, TenantIntegrationConstant::FARDAR_DEFAULT_FIRST_KG_FEE),
                'each_additional_kg_fee' => $fee(
                    $settings['additional_kg_fee'] ?? null,
                    TenantIntegrationConstant::FARDAR_DEFAULT_ADDITIONAL_KG_FEE
                ),
            ],
            'pickup' => [
                'description' => 'The customer can collect the order, with no delivery fee, if the business '
                    . 'rules allow it.',
                'address' => trim(implode(', ', array_filter([$tenant?->address, $tenant?->city]))) ?: null,
            ],
        ];
    }

    /**
     *
     * Summary: The latest orders of the customer with this chat's phone number
     *
     * @param WhatsappConversation $conversation
     * @return array
     * @throws Exception
     */
    private function myOrders(WhatsappConversation $conversation): array
    {
        $orders = $this->whatsappBotRepository->ordersByCustomerPhone(
            $conversation->tenant_id,
            $conversation->phone,
            WhatsappBotConstant::ORDERS_LIMIT
        );

        if ($orders->isEmpty()) {
            return [
                'orders' => [],
                'note' => 'No orders were placed with this WhatsApp number. The order may be under another '
                    . 'number: ask for the order number (ORD-...) and hand over to staff to check.',
            ];
        }

        return [
            'orders' => $orders->map(fn(Order $order) => [
                'order_number' => $order->code,
                'placed_on' => $order->created_at?->timezone(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString(),
                'status' => $order->status_label,
                'items' => $order->items->map(
                    fn($item) => rtrim((float)$item->quantity . ' x ' . $item->product_name
                        . ($item->variant_name ? ' (' . $item->variant_name . ')' : ''))
                )->all(),
                'total' => (float)$order->total,
                'paid' => (float)$order->paid_amount,
                'balance' => round((float)$order->total - (float)$order->paid_amount, 2),
                'payment_method' => $order->payment_method_label,
                'delivery_method' => $order->delivery_method_label,
                'delivery_date' => $order->delivery_date?->toDateString(),
                'courier_tracking_number' => $order->courier_waybill,
            ])->all(),
        ];
    }

    /**
     *
     * Summary: Take the bot's hand-over request (the chat is moved to staff by the caller)
     *
     * @param array $input
     * @param array|null $handoff
     * @return array
     */
    private function handoff(array $input, array|null &$handoff): array
    {
        $reason = (string)($input['reason'] ?? '');

        $handoff = [
            'reason' => in_array($reason, WhatsappConversationConstant::BOT_HANDOFF_REASONS, true)
                ? $reason
                : WhatsappConversationConstant::HANDOFF_OTHER,
            'summary' => mb_substr(trim((string)($input['summary'] ?? '')), 0, 2000),
        ];

        return [
            'handed_over' => true,
            'note' => 'Staff will now see this chat. Tell the customer the team will reply, then stop.',
        ];
    }
}
