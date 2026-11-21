<?php

namespace App\Services\Order;

use App\Constants\OrderConstant;
use App\Constants\OrderPaymentConstant;
use App\Constants\StockMovementConstant;
use App\Constants\TenantIntegrationConstant;
use App\Constants\TenantSettingConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Order;
use App\Repositories\Order\OrderRepository;
use App\Repositories\OrderPayment\OrderPaymentRepository;
use App\Repositories\ProductVariant\ProductVariantRepository;
use App\Repositories\TenantIntegration\TenantIntegrationRepository;
use App\Services\Courier\FardarCourierService;
use App\Services\Customer\CustomerService;
use App\Services\Customization\CustomizationService;
use App\Services\Quotation\QuotationService;
use App\Services\StockMovement\StockMovementService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderService
{
    protected OrderRepository $orderRepository;
    protected ProductVariantRepository $productVariantRepository;
    protected StockMovementService $stockMovementService;
    protected CustomerService $customerService;
    protected TenantIntegrationRepository $tenantIntegrationRepository;
    protected FardarCourierService $fardarCourierService;
    protected OrderPaymentRepository $orderPaymentRepository;
    protected QuotationService $quotationService;
    protected CustomizationService $customizationService;

    /**
     * @param OrderRepository $orderRepository
     * @param ProductVariantRepository $productVariantRepository
     * @param StockMovementService $stockMovementService
     * @param CustomerService $customerService
     * @param TenantIntegrationRepository $tenantIntegrationRepository
     * @param FardarCourierService $fardarCourierService
     * @param OrderPaymentRepository $orderPaymentRepository
     * @param QuotationService $quotationService
     * @param CustomizationService $customizationService
     */
    public function __construct(
        OrderRepository             $orderRepository,
        ProductVariantRepository    $productVariantRepository,
        StockMovementService        $stockMovementService,
        CustomerService             $customerService,
        TenantIntegrationRepository $tenantIntegrationRepository,
        FardarCourierService        $fardarCourierService,
        OrderPaymentRepository      $orderPaymentRepository,
        QuotationService            $quotationService,
        CustomizationService        $customizationService
    )
    {
        $this->quotationService = $quotationService;
        $this->customizationService = $customizationService;
        $this->orderPaymentRepository = $orderPaymentRepository;
        $this->tenantIntegrationRepository = $tenantIntegrationRepository;
        $this->fardarCourierService = $fardarCourierService;
        $this->orderRepository = $orderRepository;
        $this->productVariantRepository = $productVariantRepository;
        $this->stockMovementService = $stockMovementService;
        $this->customerService = $customerService;
    }

    /**
     *
     * Summary: Retrieve all orders with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $search = $search ?? [];
            $search['tenant_id'] = TenantContextHelper::requireTenantId();

            return $this->orderRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching orders-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific order by ID
     *
     * @param int $orderId
     * @return Order
     * @throws Exception
     */
    public function show(int $orderId): Order
    {
        try {
            $order = $this->orderRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                orderId: $orderId
            );

            $order->load([
                'customer:id,code,name,phone,phone_other,address,city',
                'items.productVariant' => fn($query) => $query->select([
                    'id',
                    'product_id',
                    'image',
                    'selling_price',
                    'wholesale_price',
                    'stock_quantity',
                    'is_active',
                    'deleted_at',
                ]),
                'items.productVariant.product:id,unit,is_manufacturable',
                'items.customizations',
                'productionOrders:id,order_id,code,product_variant_id,status,quantity,received_quantity,completed_at',
                'statusHistories.createdBy:id,name',
                'payments.createdBy:id,name',
                'attachments.createdBy:id,name',
                'invoice:id,order_id,code',
                'quotation:id,order_id,code,status,valid_until',
                'createdBy:id,name',
                'updatedBy:id,name',
            ]);

            return $order;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an order-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new order
     *
     * @param array $orderData
     * @return Order
     * @throws Throwable
     */
    public function store(array $orderData): Order
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();

            $orderItems = $this->buildItems(
                tenantId: $tenantId,
                orderItems: $orderData['order_items'],
                existingItems: new Collection()
            );

            $orderData = $this->resolveCustomer($orderData);
            $orderData = $this->normalizeDelivery($orderData);
            $orderData = array_merge($orderData, $this->calculateTotals(
                orderData: $orderData,
                orderItems: $orderItems,
                paidAmount: round((float)($orderData['paid_amount'] ?? 0), 2),
                overpaidMessage: 'The advance can\'t be more than the order total.'
            ));
            $orderData['tenant_id'] = $tenantId;
            $orderData['status'] = $orderData['status'] ?? OrderConstant::STATUS_CONFIRMED;

            $orderData['sold_at'] = in_array((int)$orderData['status'], OrderConstant::STOCK_HOLDING_STATUSES, true)
                ? now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString()
                : null;
            $orderData['created_by'] = Auth::id() ?? null;

            $order = $this->orderRepository->store($orderData);

            $this->customizationService->saveLines(
                savedItems: $this->orderRepository->syncOrderItems($order, $orderItems),
                itemsData: $orderItems
            );

            if ($order->paid_amount > 0) {
                $this->orderPaymentRepository->store([
                    'tenant_id' => $tenantId,
                    'order_id' => $order->id,
                    'amount' => $order->paid_amount,
                    'payment_method' => $orderData['advance_payment_method'],
                    'reference' => $orderData['advance_reference'] ?? null,
                    'description' => OrderPaymentConstant::ADVANCE_DESCRIPTION,
                    'paid_at' => now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString(),
                    'created_by' => Auth::id() ?? null,
                ]);
            }

            $quotation = null;

            if (!empty($orderData['quotation_id'])) {
                $quotation = $this->quotationService->markConverted(
                    quotationId: (int)$orderData['quotation_id'],
                    order: $order
                );
            }

            $this->orderRepository->storeStatusHistory([
                'order_id' => $order->id,
                'from_status' => null,
                'to_status' => $order->status,
                'remarks' => $quotation ? 'Order created from quotation ' . $quotation->code : 'Order created',
                'created_by' => Auth::id() ?? null,
            ]);

            if (in_array($order->status, OrderConstant::STOCK_HOLDING_STATUSES, true)) {
                $this->moveStock(
                    order: $order,
                    quantities: $this->quantitiesByVariant($orderItems, -1),
                    orderItems: $orderItems,
                    remarks: 'Order ' . $order->code
                );
            }

            DB::commit();

            return $order;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating an order-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the order
     *
     * @param int $orderId
     * @param array $orderData
     * @return Order
     * @throws Throwable
     */
    public function update(int $orderId, array $orderData): Order
    {
        try {
            DB::beginTransaction();

            $order = $this->orderRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                orderId: $orderId
            );

            if (!in_array($order->status, OrderConstant::EDITABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'A ' . strtolower($order->status_label) . ' order can no longer be edited.',
                ]);
            }

            if ($order->courier_waybill) {
                throw ValidationException::withMessages([
                    'status' => 'This order is booked with '
                        . (OrderConstant::DELIVERY_METHODS[$order->delivery_method] ?? 'the courier')
                        . ' (waybill ' . $order->courier_waybill . '), so it can no longer be edited.',
                ]);
            }

            $existingItems = $this->orderRepository->itemsFor($order->id)->keyBy('id');

            $orderItems = $this->buildItems(
                tenantId: $order->tenant_id,
                orderItems: $orderData['order_items'],
                existingItems: $existingItems
            );

            $paidAmount = $this->orderPaymentRepository->totalFor($order->id);

            $orderData = $this->resolveCustomer($orderData);
            $orderData = $this->normalizeDelivery($orderData);
            $orderData = array_merge($orderData, $this->calculateTotals(
                orderData: $orderData,
                orderItems: $orderItems,
                paidAmount: $paidAmount,
                overpaidMessage: 'Rs. ' . number_format($paidAmount, 2) . ' is already paid for this order, '
                . 'more than the new total. Delete a payment first.'
            ));
            $orderData['updated_by'] = Auth::id() ?? null;

            $order = $this->orderRepository->update($order, $orderData);

            $this->customizationService->saveLines(
                savedItems: $this->orderRepository->syncOrderItems($order, $orderItems),
                itemsData: $orderItems
            );

            if (in_array($order->status, OrderConstant::STOCK_HOLDING_STATUSES, true)) {
                $quantities = $this->quantitiesByVariant($orderItems, -1);

                foreach ($this->quantitiesByVariant($existingItems->values()->toArray(), 1) as $productVariantId => $quantity) {
                    $quantities[$productVariantId] = round(($quantities[$productVariantId] ?? 0) + $quantity, 3);
                }

                $this->moveStock(
                    order: $order,
                    quantities: $quantities,
                    orderItems: $orderItems,
                    remarks: 'Order ' . $order->code . ' edited'
                );
            }

            DB::commit();

            return $order;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the order-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the order
     *
     * @param int $orderId
     * @return bool
     * @throws Throwable
     */
    public function destroy(int $orderId): bool
    {
        try {
            DB::beginTransaction();

            $order = $this->orderRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                orderId: $orderId
            );

            if (!in_array($order->status, OrderConstant::DELETABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending or cancelled orders can be deleted. Cancel this order first.',
                ]);
            }

            if ($this->orderPaymentRepository->totalFor($order->id) > 0) {
                throw ValidationException::withMessages([
                    'status' => 'This order has payments recorded. Delete its payments first.',
                ]);
            }

            if ($order->invoice()->exists()) {
                throw ValidationException::withMessages([
                    'status' => 'This order has an invoice, so it can\'t be deleted.',
                ]);
            }

            $this->quotationService->releaseOrder($order);

            $deleted = $this->orderRepository->destroy($order);

            DB::commit();

            return $deleted;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while deleting the order-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the order status
     *
     * @param int $orderId
     * @param array $orderData
     * @return Order
     * @throws Throwable
     */
    public function updateStatus(int $orderId, array $orderData): Order
    {
        try {
            DB::beginTransaction();

            $order = $this->orderRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                orderId: $orderId
            );

            $fromStatus = $order->status;
            $toStatus = (int)$orderData['status'];

            if (!in_array($toStatus, OrderConstant::transitionsFor($fromStatus, $order->delivery_method), true)) {
                throw ValidationException::withMessages([
                    'status' => 'A ' . strtolower($order->status_label) . ' order can\'t be marked '
                        . strtolower(OrderConstant::STATUSES[$toStatus]) . '.',
                ]);
            }

            if (in_array($order->delivery_method, OrderConstant::COURIER_DELIVERY_METHODS, true) &&
                in_array($toStatus, OrderConstant::COURIER_BOOKING_REQUIRED_STATUSES, true) &&
                !$order->courier_waybill
            ) {
                throw ValidationException::withMessages([
                    'courier' => 'Book this order with '
                        . OrderConstant::DELIVERY_METHODS[$order->delivery_method]
                        . ' before marking it ' . strtolower(OrderConstant::STATUSES[$toStatus]) . '.',
                ]);
            }

            $heldStock = in_array($fromStatus, OrderConstant::STOCK_HOLDING_STATUSES, true);
            $holdsStock = in_array($toStatus, OrderConstant::STOCK_HOLDING_STATUSES, true);

            if ($heldStock !== $holdsStock) {
                $orderItems = $this->orderRepository->itemsFor($order->id)->toArray();

                $this->moveStock(
                    order: $order,
                    quantities: $this->quantitiesByVariant($orderItems, $holdsStock ? -1 : 1),
                    orderItems: $orderItems,
                    remarks: 'Order ' . $order->code . ' ' . strtolower(OrderConstant::STATUSES[$toStatus])
                );
            }

            $statusData = [
                'status' => $toStatus,
                'updated_by' => Auth::id() ?? null,
            ];

            // Taking stock sells the order today; giving it back (cancelled) unsells it. A
            // returned order keeps its date but is left out of the profit report by its status
            if ($heldStock !== $holdsStock && $toStatus !== OrderConstant::STATUS_RETURNED) {
                $statusData['sold_at'] = $holdsStock ? now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString() : null;
            }

            $order = $this->orderRepository->update($order, $statusData);

            $this->orderRepository->storeStatusHistory([
                'order_id' => $order->id,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'remarks' => $orderData['remarks'] ?? null,
                'created_by' => Auth::id() ?? null,
            ]);

            DB::commit();

            return $order;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the order status-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the delivery methods for the order form, with the courier fee rates
     * Cached per tenant; TenantIntegrationService clears it when an integration is saved or deleted
     *
     * @return array<int, array<string, mixed>>
     * @throws Exception
     */
    public function deliveryOptions(): array
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();

            return Cache::remember(
                OrderConstant::deliveryOptionsCacheKey($tenantId),
                OrderConstant::DELIVERY_OPTIONS_CACHE_SECONDS,
                fn() => $this->buildDeliveryOptions($tenantId)
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching delivery options-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Build the delivery options from the tenant's Fardar integration, or the default
     * fee rates when it isn't connected
     *
     * @param int $tenantId
     * @return array<int, array<string, mixed>>
     * @throws Exception
     */
    private function buildDeliveryOptions(int $tenantId): array
    {
        $fardarIntegration = $this->tenantIntegrationRepository->findActiveByProvider(
            tenantId: $tenantId,
            provider: TenantIntegrationConstant::PROVIDER_FARDAR
        );

        $fardarSettings = $fardarIntegration?->settings ?? [];

        return [
            [
                'value' => OrderConstant::DELIVERY_METHOD_FARDAR,
                'label' => OrderConstant::DELIVERY_METHODS[OrderConstant::DELIVERY_METHOD_FARDAR],
                'is_courier' => true,
                'is_connected' => $fardarIntegration !== null,
                'first_kg_fee' => $this->feeSetting(
                    value: $fardarSettings['first_kg_fee'] ?? null,
                    default: TenantIntegrationConstant::FARDAR_DEFAULT_FIRST_KG_FEE
                ),
                'additional_kg_fee' => $this->feeSetting(
                    value: $fardarSettings['additional_kg_fee'] ?? null,
                    default: TenantIntegrationConstant::FARDAR_DEFAULT_ADDITIONAL_KG_FEE
                ),
            ],
            [
                'value' => OrderConstant::DELIVERY_METHOD_PICKUP,
                'label' => OrderConstant::DELIVERY_METHODS[OrderConstant::DELIVERY_METHOD_PICKUP],
                'is_courier' => false,
            ],
        ];
    }

    /**
     *
     * Summary: A fee rate from the integration settings, or the default when it isn't set
     *
     * @param mixed $value
     * @param float $default
     * @return float
     */
    private function feeSetting(mixed $value, float $default): float
    {
        return $value === null || $value === '' ? $default : round((float)$value, 2);
    }

    /**
     *
     * Summary: A collected order isn't sent by courier, so it has no package weight or delivery fee
     *
     * @param array $orderData
     * @return array
     */
    private function normalizeDelivery(array $orderData): array
    {
        if ((int)$orderData['delivery_method'] === OrderConstant::DELIVERY_METHOD_PICKUP) {
            $orderData['package_weight'] = null;
            $orderData['delivery_fee'] = 0;
        }

        return $orderData;
    }

    /**
     *
     * Summary: Save the new customer sent with the order, inside the order's transaction, so the
     * customer is only kept when the order is saved. An existing customer_id is left as it is.
     *
     * @param array $orderData
     * @return array
     * @throws Exception
     */
    private function resolveCustomer(array $orderData): array
    {
        if (empty($orderData['customer'])) {
            return $orderData;
        }

        $customer = $this->customerService->store($orderData['customer']);

        $orderData['customer_id'] = $customer->id;
        unset($orderData['customer']);

        return $orderData;
    }

    /**
     *
     * Summary: Turn the requested items into rows to save, with the product snapshot and line total
     * A variant that is new to the order must be active; items already on it keep their snapshot
     *
     * @param int $tenantId
     * @param array $orderItems
     * @param Collection $existingItems
     * @return array<int, array>
     * @throws Exception
     */
    private function buildItems(int $tenantId, array $orderItems, Collection $existingItems): array
    {
        $orderItems = array_values($orderItems);

        $productVariants = $this->productVariantRepository->findMany(
            tenantId: $tenantId,
            productVariantIds: array_column($orderItems, 'product_variant_id')
        )->keyBy('id');

        $rows = [];

        foreach ($orderItems as $index => $orderItemData) {
            $existingItem = null;

            if (!empty($orderItemData['id'])) {
                $existingItem = $existingItems->get((int)$orderItemData['id']);

                if (!$existingItem) {
                    throw ValidationException::withMessages([
                        'order_items.' . $index . '.id' => 'This item does not belong to the order.',
                    ]);
                }
            }

            $productVariant = $productVariants->get((int)$orderItemData['product_variant_id']);
            $keepsVariant = $existingItem && $existingItem->product_variant_id === $productVariant->id;

            if (!$keepsVariant && (
                    $productVariant->trashed()
                    || !$productVariant->is_active
                    || !$productVariant->product
                    || !$productVariant->product->is_active
                )) {
                throw ValidationException::withMessages([
                    'order_items.' . $index . '.product_variant_id' => 'This product is not available for sale.',
                ]);
            }

            $unitPrice = round((float)$orderItemData['unit_price'], 2);
            $quantity = round((float)$orderItemData['quantity'], 3);
            $discountType = (int)($orderItemData['discount_type'] ?? OrderConstant::DISCOUNT_TYPE_AMOUNT);
            $discountValue = round((float)($orderItemData['discount_value'] ?? 0), 2);

            $customizationLines = $this->customizationService->buildLines(
                tenantId: $tenantId,
                customizationLines: $orderItemData['customizations'] ?? [],
                itemQuantity: $quantity,
                existingLines: $existingItem ? $existingItem->customizations->keyBy('id') : new Collection(),
                field: 'order_items.' . $index . '.customizations'
            );

            $grossTotal = round($unitPrice * $quantity + $customizationLines['total'], 2);

            $discount = $this->discountAmount(
                discountType: $discountType,
                discountValue: $discountValue,
                baseAmount: $grossTotal,
                field: 'order_items.' . $index . '.discount_value',
                limitMessage: 'The discount can\'t be more than the line total.'
            );

            $rows[] = [
                'id' => $existingItem?->id,
                'product_variant_id' => $productVariant->id,
                'product_name' => $keepsVariant ? $existingItem->product_name : $productVariant->product->name,
                'variant_name' => $keepsVariant ? $existingItem->variant_name : $productVariant->name,
                'sku' => $keepsVariant ? $existingItem->sku : $productVariant->sku,
                'price_type' => $orderItemData['price_type'],
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'customization_total' => $customizationLines['total'],
                'customizations' => $customizationLines['rows'],
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount' => $discount,
                'line_total' => round($grossTotal - $discount, 2),
                'remarks' => $orderItemData['remarks'] ?? null,
                'position' => $index,
            ];
        }

        return $rows;
    }

    /**
     *
     * Summary: Order totals and payment status, worked out on the server from the saved items.
     * The paid amount comes from the order's payments (or the advance on a new order), for COD and
     * prepaid orders alike; what is left is collected by the courier on a COD order
     *
     * @param array $orderData
     * @param array $orderItems
     * @param float $paidAmount
     * @param string $overpaidMessage
     * @return array<string, mixed>
     * @throws ValidationException
     */
    private function calculateTotals(
        array  $orderData,
        array  $orderItems,
        float  $paidAmount,
        string $overpaidMessage
    ): array
    {
        $subtotal = round(array_sum(array_column($orderItems, 'line_total')), 2);
        $discountType = (int)($orderData['discount_type'] ?? OrderConstant::DISCOUNT_TYPE_AMOUNT);
        $discountValue = round((float)($orderData['discount_value'] ?? 0), 2);
        $deliveryFee = round((float)($orderData['delivery_fee'] ?? 0), 2);

        $discount = $this->discountAmount(
            discountType: $discountType,
            discountValue: $discountValue,
            baseAmount: $subtotal,
            field: 'discount_value',
            limitMessage: 'The discount can\'t be more than the items total.'
        );

        $total = round($subtotal - $discount + $deliveryFee, 2);
        $isCod = (int)$orderData['payment_method'] === OrderConstant::PAYMENT_METHOD_COD;

        if ($paidAmount > $total) {
            throw ValidationException::withMessages([
                'paid_amount' => $overpaidMessage,
            ]);
        }

        return [
            'subtotal' => $subtotal,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'discount' => $discount,
            'delivery_fee' => $deliveryFee,
            'total' => $total,
            'paid_amount' => $paidAmount,
            'cod_amount' => $isCod ? round($total - $paidAmount, 2) : 0,
            'payment_status' => OrderConstant::paymentStatusFor($paidAmount, $total),
        ];
    }

    /**
     *
     * Summary: The amount a discount comes to: a fixed amount, or a percentage of the base amount.
     * A percentage can't pass 100 and an amount can't pass the base amount.
     *
     * @param int $discountType
     * @param float $discountValue
     * @param float $baseAmount
     * @param string $field
     * @param string $limitMessage
     * @return float
     * @throws ValidationException
     */
    private function discountAmount(
        int    $discountType,
        float  $discountValue,
        float  $baseAmount,
        string $field,
        string $limitMessage
    ): float
    {
        if ($discountType === OrderConstant::DISCOUNT_TYPE_PERCENTAGE) {
            if ($discountValue > 100) {
                throw ValidationException::withMessages([
                    $field => 'The discount can\'t be more than 100%.',
                ]);
            }

            return round($baseAmount * $discountValue / 100, 2);
        }

        if ($discountValue > $baseAmount) {
            throw ValidationException::withMessages([
                $field => $limitMessage,
            ]);
        }

        return $discountValue;
    }

    /**
     *
     * Summary: Total quantity per variant, signed (-1 to take out of stock, 1 to put back)
     *
     * @param array $orderItems
     * @param int $sign
     * @return array<int, float>
     */
    private function quantitiesByVariant(array $orderItems, int $sign): array
    {
        $quantities = [];

        foreach ($orderItems as $orderItem) {
            $productVariantId = (int)$orderItem['product_variant_id'];
            $quantities[$productVariantId] = round(
                ($quantities[$productVariantId] ?? 0) + $sign * (float)$orderItem['quantity'],
                3
            );
        }

        return $quantities;
    }

    /**
     *
     * Summary: Record a sale (negative) or sale-return (positive) stock movement per variant.
     * Variants are locked in ID order so two orders can't deadlock, and a stock error is
     * reported against the matching order item.
     *
     * @param Order $order
     * @param array $quantities
     * @param array $orderItems
     * @param string $remarks
     * @return void
     * @throws Throwable
     */
    private function moveStock(Order $order, array $quantities, array $orderItems, string $remarks): void
    {
        ksort($quantities);

        $itemIndexes = array_flip(
            array_map('intval', array_column(array_values($orderItems),
                'product_variant_id'))
        );

        foreach ($quantities as $productVariantId => $quantity) {
            if ($quantity == 0) {
                continue;
            }

            $errorKey = isset($itemIndexes[$productVariantId])
                ? 'order_items.' . $itemIndexes[$productVariantId] . '.quantity'
                : 'order_items';

            try {
                $this->stockMovementService->store([
                    'product_variant_id' => $productVariantId,
                    'type' => $quantity < 0 ? StockMovementConstant::TYPE_SALE : StockMovementConstant::TYPE_SALE_RETURN,
                    'quantity' => $quantity,
                    'reference_type' => Order::class,
                    'reference_id' => $order->id,
                    'remarks' => $remarks,
                ]);

            } catch (ValidationException $exception) {
                throw ValidationException::withMessages([
                    $errorKey => collect($exception->errors())->flatten()->first(),
                ]);

            } catch (ModelNotFoundException) {
                throw ValidationException::withMessages([
                    $errorKey => 'A product on this order no longer exists.',
                ]);
            }
        }
    }

    /**
     *
     * Summary: Book the order with the courier
     *
     * @param int $orderId
     * @return Order
     * @throws Throwable
     */
    public function bookCourier(int $orderId): Order
    {
        try {
            DB::beginTransaction();

            $order = $this->orderRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                orderId: $orderId
            );

            if (!in_array($order->delivery_method, OrderConstant::COURIER_DELIVERY_METHODS, true)) {
                throw ValidationException::withMessages([
                    'courier' => 'A store pickup order isn\'t sent by courier.',
                ]);
            }

            if ($order->courier_waybill) {
                throw ValidationException::withMessages([
                    'courier' => 'This order is already booked (waybill ' . $order->courier_waybill . ').',
                ]);
            }

            if (!in_array($order->status, OrderConstant::COURIER_BOOKABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'courier' => 'A ' . strtolower($order->status_label) . ' order can\'t be booked with the courier.',
                ]);
            }

            $integration = $this->tenantIntegrationRepository->findActiveByProvider(
                tenantId: $order->tenant_id,
                provider: TenantIntegrationConstant::PROVIDER_FARDAR
            );

            if (!$integration || empty($integration->credentials['client_id']) ||
                empty($integration->credentials['api_key'])
            ) {
                throw ValidationException::withMessages([
                    'courier' => 'Connect Fardar Express in Settings → Integrations to book parcels.',
                ]);
            }

            if (!$order->delivery_address || !$order->city) {
                throw ValidationException::withMessages([
                    'courier' => 'Add the delivery address and city to the order before booking.',
                ]);
            }

            $waybill = $this->fardarCourierService->book(
                credentials: $integration->credentials,
                parcelData: $this->fardarParcelData($order)
            );

            $order = $this->orderRepository->update($order, [
                'courier_waybill' => $waybill,
                'courier_booked_at' => now(),
                'updated_by' => Auth::id() ?? null,
            ]);

            DB::commit();

            return $order;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while booking the order with the courier-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The parcel as Fardar Express expects it. The weight is sent in whole kg (part of a
     * kg counts as a full kg, 1 kg when none is set) and the amount is what the rider collects.
     *
     * @param Order $order
     * @return array<string, mixed>
     * @throws Exception
     */
    private function fardarParcelData(Order $order): array
    {
        $description = $this->orderRepository->itemsFor($order->id)
            ->map(fn($item) => trim($item->product_name . ($item->variant_name ? ' - ' . $item->variant_name : ''))
                . ' x ' . (float)$item->quantity)
            ->implode(', ');

        return [
            'order_id' => $order->code,
            'parcel_weight' => max(1, (int)ceil(round((float)($order->package_weight ?? 1), 3))),
            'parcel_description' => mb_strimwidth($description, 0, 250, '...'),
            'recipient_name' => $order->recipient_name,
            'recipient_contact_1' => $order->recipient_phone,
            'recipient_contact_2' => $order->recipient_phone_other ?? '',
            'recipient_address' => $order->delivery_address,
            'recipient_city' => $order->city,
            'amount' => (float)$order->cod_amount,
            'exchange' => 0,
        ];
    }
}
