<?php

namespace App\Services\Purchase;

use App\Constants\OrderConstant;
use App\Constants\PurchaseConstant;
use App\Constants\RawMaterialMovementConstant;
use App\Constants\StockMovementConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Repositories\ProductVariant\ProductVariantRepository;
use App\Repositories\Purchase\PurchaseRepository;
use App\Repositories\RawMaterial\RawMaterialRepository;
use App\Services\RawMaterialMovement\RawMaterialMovementService;
use App\Services\StockMovement\StockMovementService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class PurchaseService
{
    protected PurchaseRepository $purchaseRepository;
    protected ProductVariantRepository $productVariantRepository;
    protected StockMovementService $stockMovementService;
    protected RawMaterialRepository $rawMaterialRepository;
    protected RawMaterialMovementService $rawMaterialMovementService;

    /**
     * @param PurchaseRepository $purchaseRepository
     * @param ProductVariantRepository $productVariantRepository
     * @param StockMovementService $stockMovementService
     * @param RawMaterialRepository $rawMaterialRepository
     * @param RawMaterialMovementService $rawMaterialMovementService
     */
    public function __construct(
        PurchaseRepository         $purchaseRepository,
        ProductVariantRepository   $productVariantRepository,
        StockMovementService       $stockMovementService,
        RawMaterialRepository      $rawMaterialRepository,
        RawMaterialMovementService $rawMaterialMovementService
    )
    {
        $this->purchaseRepository = $purchaseRepository;
        $this->productVariantRepository = $productVariantRepository;
        $this->stockMovementService = $stockMovementService;
        $this->rawMaterialRepository = $rawMaterialRepository;
        $this->rawMaterialMovementService = $rawMaterialMovementService;
    }

    /**
     *
     * Summary: Retrieve all purchases with pagination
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

            return $this->purchaseRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching purchases-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific purchase by ID, with its supplier, items and payments
     *
     * @param int $purchaseId
     * @return Purchase
     * @throws Exception
     */
    public function show(int $purchaseId): Purchase
    {
        try {
            $purchase = $this->purchaseRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                purchaseId: $purchaseId
            );

            $purchase->load([
                'supplier:id,code,name,contact_person,phone,phone_other,email,address,city,deleted_at',
                'items.productVariant' => fn($query) => $query->select([
                    'id',
                    'product_id',
                    'image',
                    'stock_quantity',
                    'is_active',
                    'deleted_at',
                ]),
                'items.rawMaterial:id,code,name,unit,stock_quantity,is_active,deleted_at',
                'payments.createdBy:id,name',
                'attachments.createdBy:id,name',
                'createdBy:id,name',
                'updatedBy:id,name',
            ]);

            return $purchase;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a purchase-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new purchase as a draft, ordered, or received at once. A received purchase
     * adds its items to stock
     *
     * @param array $purchaseData
     * @return Purchase
     * @throws Throwable
     */
    public function store(array $purchaseData): Purchase
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();

            $purchaseItems = $this->buildItems(
                tenantId: $tenantId,
                purchaseItems: $purchaseData['purchase_items'],
                existingItems: new Collection()
            );

            $status = (int)($purchaseData['status'] ?? PurchaseConstant::STATUS_DRAFT);

            $purchaseData = array_merge($purchaseData, $this->calculateTotals(
                purchaseData: $purchaseData,
                purchaseItems: $purchaseItems
            ));
            $purchaseData['tenant_id'] = $tenantId;
            $purchaseData['status'] = $status;
            $purchaseData['payment_status'] = OrderConstant::paymentStatusFor(0, $purchaseData['total']);
            $purchaseData['received_at'] = $status === PurchaseConstant::STATUS_RECEIVED ? now() : null;
            $purchaseData['created_by'] = Auth::id() ?? null;

            $purchase = $this->purchaseRepository->store($purchaseData);

            $this->purchaseRepository->syncPurchaseItems($purchase, $purchaseItems);

            if ($status === PurchaseConstant::STATUS_RECEIVED) {
                $this->moveStock(
                    purchase: $purchase,
                    type: StockMovementConstant::TYPE_PURCHASE,
                    errorKey: 'status'
                );
            }

            DB::commit();

            return $purchase;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a purchase-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update a draft or ordered purchase. Its total can't go under what is already paid
     *
     * @param int $purchaseId
     * @param array $purchaseData
     * @return Purchase
     * @throws Throwable
     */
    public function update(int $purchaseId, array $purchaseData): Purchase
    {
        try {
            DB::beginTransaction();

            $purchase = $this->purchaseRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                purchaseId: $purchaseId
            );

            if (!in_array($purchase->status, PurchaseConstant::EDITABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'A ' . strtolower($purchase->status_label) . ' purchase can\'t be edited.',
                ]);
            }

            $purchaseItems = $this->buildItems(
                tenantId: $purchase->tenant_id,
                purchaseItems: $purchaseData['purchase_items'],
                existingItems: $this->purchaseRepository->itemsFor($purchase->id)->keyBy('id')
            );

            $purchaseData = array_merge($purchaseData, $this->calculateTotals(
                purchaseData: $purchaseData,
                purchaseItems: $purchaseItems
            ));

            $paidAmount = round((float)$purchase->paid_amount, 2);

            if ($purchaseData['total'] < $paidAmount) {
                throw ValidationException::withMessages([
                    'purchase_items' => 'The total can\'t be less than the Rs. ' . number_format($paidAmount, 2)
                        . ' already paid. Delete a payment first.',
                ]);
            }

            $purchaseData['payment_status'] = OrderConstant::paymentStatusFor($paidAmount, $purchaseData['total']);
            $purchaseData['updated_by'] = Auth::id() ?? null;

            $purchase = $this->purchaseRepository->update($purchase, $purchaseData);

            $this->purchaseRepository->syncPurchaseItems($purchase, $purchaseItems);

            DB::commit();

            return $purchase;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the purchase-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete a draft or cancelled purchase that has no payments
     *
     * @param int $purchaseId
     * @return bool
     * @throws Throwable
     */
    public function destroy(int $purchaseId): bool
    {
        try {
            DB::beginTransaction();

            $purchase = $this->purchaseRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                purchaseId: $purchaseId
            );

            if (!in_array($purchase->status, PurchaseConstant::DELETABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'A ' . strtolower($purchase->status_label) . ' purchase can\'t be deleted. '
                        . 'Cancel it first.',
                ]);
            }

            $this->ensureNoPayments(
                purchase: $purchase,
                action: 'deleted'
            );

            $deleted = $this->purchaseRepository->destroy($purchase);

            DB::commit();

            return $deleted;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while deleting the purchase-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Move the purchase to another status (PurchaseConstant::TRANSITIONS). Receiving adds
     * its items to stock; cancelling a received purchase takes them back out, which is refused if
     * the stock has since been sold. A purchase with payments can't be cancelled
     *
     * @param int $purchaseId
     * @param array $purchaseData
     * @return Purchase
     * @throws Throwable
     */
    public function updateStatus(int $purchaseId, array $purchaseData): Purchase
    {
        try {
            DB::beginTransaction();

            $purchase = $this->purchaseRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                purchaseId: $purchaseId
            );

            $fromStatus = $purchase->status;
            $toStatus = (int)$purchaseData['status'];

            if (!in_array($toStatus, PurchaseConstant::TRANSITIONS[$fromStatus] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'A ' . strtolower($purchase->status_label) . ' purchase can\'t be marked '
                        . strtolower(PurchaseConstant::STATUSES[$toStatus]) . '.',
                ]);
            }

            if ($toStatus === PurchaseConstant::STATUS_CANCELLED) {
                $this->ensureNoPayments(
                    purchase: $purchase,
                    action: 'cancelled'
                );
            }

            if ($toStatus === PurchaseConstant::STATUS_RECEIVED) {
                $this->moveStock(
                    purchase: $purchase,
                    type: StockMovementConstant::TYPE_PURCHASE,
                    errorKey: 'status'
                );
            }

            if ($fromStatus === PurchaseConstant::STATUS_RECEIVED && $toStatus === PurchaseConstant::STATUS_CANCELLED) {
                $this->moveStock(
                    purchase: $purchase,
                    type: StockMovementConstant::TYPE_PURCHASE_RETURN,
                    errorKey: 'status'
                );
            }

            $purchase = $this->purchaseRepository->update($purchase, [
                'status' => $toStatus,
                'received_at' => $toStatus === PurchaseConstant::STATUS_RECEIVED ? now() : $purchase->received_at,
                'updated_by' => Auth::id() ?? null,
            ]);

            DB::commit();

            return $purchase;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the purchase status-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Refuse to delete or cancel a purchase that has payments; they must be deleted first
     *
     * @param Purchase $purchase
     * @param string $action
     * @return void
     * @throws ValidationException
     */
    private function ensureNoPayments(Purchase $purchase, string $action): void
    {
        if ((float)$purchase->paid_amount > 0) {
            throw ValidationException::withMessages([
                'status' => 'This purchase has payments, so it can\'t be ' . $action . '. Delete its payments first.',
            ]);
        }
    }

    /**
     *
     * Summary: Add the purchase's items to stock (TYPE_PURCHASE) or take them back out
     * (TYPE_PURCHASE_RETURN), with the purchase as the movement reference. Product lines move
     * product stock and raw material lines move raw material stock; rows are locked in ID order.
     * Receiving saves each line's landed cost and moves stock at it, so it feeds the average cost;
     * a return takes the same cost back out (one received before costing moves at the average).
     * Runs inside the caller's transaction
     *
     * @param Purchase $purchase
     * @param int $type
     * @param string $errorKey
     * @return void
     * @throws Exception
     */
    private function moveStock(Purchase $purchase, int $type, string $errorKey): void
    {
        $purchaseItems = $this->purchaseRepository->itemsFor($purchase->id);
        $isReceiving = $type === StockMovementConstant::TYPE_PURCHASE;
        $sign = $isReceiving ? 1 : -1;
        $remarks = ($isReceiving ? 'Received with purchase ' : 'Purchase cancelled: ') . $purchase->code;

        if ($isReceiving) {
            $landedCosts = $this->landedCosts($purchase, $purchaseItems);

            foreach ($purchaseItems as $purchaseItem) {
                $this->purchaseRepository->updateItemLandedCost(
                    purchaseItem: $purchaseItem,
                    landedCost: $landedCosts[$purchaseItem->id]
                );
            }
        }

        $productItems = $purchaseItems->whereNotNull('product_variant_id')->sortBy('product_variant_id');
        $rawMaterialItems = $purchaseItems->whereNotNull('raw_material_id')->sortBy('raw_material_id');

        foreach ($productItems as $purchaseItem) {
            $this->moveItemStock(
                purchaseItem: $purchaseItem,
                errorKey: $errorKey,
                store: fn() => $this->stockMovementService->store([
                    'product_variant_id' => $purchaseItem->product_variant_id,
                    'type' => $type,
                    'quantity' => $sign * (float)$purchaseItem->quantity,
                    'unit_cost' => $purchaseItem->landed_cost,
                    'reference_type' => Purchase::class,
                    'reference_id' => $purchase->id,
                    'remarks' => $remarks,
                ])
            );
        }

        foreach ($rawMaterialItems as $purchaseItem) {
            $this->moveItemStock(
                purchaseItem: $purchaseItem,
                errorKey: $errorKey,
                store: fn() => $this->rawMaterialMovementService->store([
                    'raw_material_id' => $purchaseItem->raw_material_id,
                    'type' => $isReceiving
                        ? RawMaterialMovementConstant::TYPE_PURCHASE
                        : RawMaterialMovementConstant::TYPE_PURCHASE_RETURN,
                    'quantity' => $sign * (float)$purchaseItem->quantity,
                    'unit_cost' => $purchaseItem->landed_cost,
                    'reference_type' => Purchase::class,
                    'reference_id' => $purchase->id,
                    'remarks' => $remarks,
                ])
            );
        }
    }

    /**
     *
     * Summary: What one unit of each line really cost: the line total plus its share of the
     * purchase's delivery fee less its share of the discount, divided by the quantity. The
     * difference is shared out by line total, or by quantity when every line is free
     *
     * @param Purchase $purchase
     * @param Collection $purchaseItems
     * @return array<int, float>
     */
    private function landedCosts(Purchase $purchase, Collection $purchaseItems): array
    {
        $subtotal = (float)$purchaseItems->sum(fn(PurchaseItem $item) => (float)$item->line_total);
        $totalQuantity = (float)$purchaseItems->sum(fn(PurchaseItem $item) => (float)$item->quantity);
        $difference = (float)$purchase->total - $subtotal;

        $landedCosts = [];

        foreach ($purchaseItems as $purchaseItem) {
            $lineTotal = (float)$purchaseItem->line_total;
            $quantity = (float)$purchaseItem->quantity;

            $weight = $subtotal > 0
                ? $lineTotal / $subtotal
                : ($totalQuantity > 0 ? $quantity / $totalQuantity : 0);

            $landedCosts[$purchaseItem->id] = $quantity > 0
                ? round(max(($lineTotal + $difference * $weight) / $quantity, 0), 4)
                : 0;
        }

        return $landedCosts;
    }

    /**
     *
     * Summary: Record one line's stock movement, reporting a stock or missing-item problem on the
     * given field
     *
     * @param PurchaseItem $purchaseItem
     * @param string $errorKey
     * @param callable $store
     * @return void
     * @throws ValidationException
     */
    private function moveItemStock(PurchaseItem $purchaseItem, string $errorKey, callable $store): void
    {
        try {
            $store();

        } catch (ValidationException $exception) {
            throw ValidationException::withMessages([
                $errorKey => collect($exception->errors())->flatten()->first(),
            ]);

        } catch (ModelNotFoundException) {
            throw ValidationException::withMessages([
                $errorKey => 'An item on this purchase (' . $purchaseItem->sku . ') no longer exists.',
            ]);
        }
    }

    /**
     *
     * Summary: Turn the requested items into rows to save, with a snapshot of what was bought and
     * the line total. Each line is a product variant or a raw material, each at most once. A new
     * product line must be a purchasable product, and a new line's item must not be deleted (an
     * inactive one can still be bought); lines already on the purchase keep their snapshot
     *
     * @param int $tenantId
     * @param array $purchaseItems
     * @param Collection $existingItems
     * @return array<int, array>
     * @throws Exception
     */
    private function buildItems(int $tenantId, array $purchaseItems, Collection $existingItems): array
    {
        $purchaseItems = array_values($purchaseItems);

        $productVariants = $this->productVariantRepository->findMany(
            tenantId: $tenantId,
            productVariantIds: array_filter(array_column($purchaseItems, 'product_variant_id'))
        )->keyBy('id');

        $rawMaterials = $this->rawMaterialRepository->findMany(
            tenantId: $tenantId,
            rawMaterialIds: array_filter(array_column($purchaseItems, 'raw_material_id'))
        )->keyBy('id');

        $rows = [];
        $seen = [];

        foreach ($purchaseItems as $index => $purchaseItemData) {
            $field = 'purchase_items.' . $index . '.product_variant_id';
            $productVariantId = !empty($purchaseItemData['product_variant_id'])
                ? (int)$purchaseItemData['product_variant_id']
                : null;
            $rawMaterialId = !empty($purchaseItemData['raw_material_id'])
                ? (int)$purchaseItemData['raw_material_id']
                : null;

            if ($productVariantId && $rawMaterialId) {
                throw ValidationException::withMessages([
                    $field => 'A line is either a product or a raw material, not both.',
                ]);
            }

            $itemKey = $productVariantId ? 'product:' . $productVariantId : 'raw:' . $rawMaterialId;

            if (isset($seen[$itemKey])) {
                throw ValidationException::withMessages([
                    $field => 'This item is already on the purchase.',
                ]);
            }

            $seen[$itemKey] = true;
            $existingItem = null;

            if (!empty($purchaseItemData['id'])) {
                $existingItem = $existingItems->get((int)$purchaseItemData['id']);

                if (!$existingItem) {
                    throw ValidationException::withMessages([
                        'purchase_items.' . $index . '.id' => 'This item does not belong to the purchase.',
                    ]);
                }
            }

            if ($productVariantId) {
                $productVariant = $productVariants->get($productVariantId);
                $keepsItem = $existingItem && $existingItem->product_variant_id === $productVariant->id;

                if (!$keepsItem && ($productVariant->trashed() || !$productVariant->product)) {
                    throw ValidationException::withMessages([
                        $field => 'This product no longer exists.',
                    ]);
                }

                if (!$keepsItem && !$productVariant->product->is_purchasable) {
                    throw ValidationException::withMessages([
                        $field => $productVariant->product->name . ' is not marked as purchasable.',
                    ]);
                }

                $snapshot = [
                    'product_name' => $productVariant->product->name,
                    'variant_name' => $productVariant->name,
                    'sku' => $productVariant->sku,
                ];

            } else {
                $rawMaterial = $rawMaterials->get($rawMaterialId);
                $keepsItem = $existingItem && $existingItem->raw_material_id === $rawMaterial->id;

                if (!$keepsItem && $rawMaterial->trashed()) {
                    throw ValidationException::withMessages([
                        $field => 'This raw material no longer exists.',
                    ]);
                }

                $snapshot = [
                    'product_name' => $rawMaterial->name,
                    'variant_name' => null,
                    'sku' => $rawMaterial->code,
                ];
            }

            $unitCost = round((float)$purchaseItemData['unit_cost'], 2);
            $quantity = round((float)$purchaseItemData['quantity'], 3);

            $rows[] = [
                'id' => $existingItem?->id,
                'product_variant_id' => $productVariantId,
                'raw_material_id' => $rawMaterialId,
                'product_name' => $keepsItem ? $existingItem->product_name : $snapshot['product_name'],
                'variant_name' => $keepsItem ? $existingItem->variant_name : $snapshot['variant_name'],
                'sku' => $keepsItem ? $existingItem->sku : $snapshot['sku'],
                'unit_cost' => $unitCost,
                'quantity' => $quantity,
                'line_total' => round($unitCost * $quantity, 2),
                'position' => $index,
            ];
        }

        return $rows;
    }

    /**
     *
     * Summary: Purchase totals, worked out on the server from the saved items:
     * total = subtotal - discount + delivery fee
     *
     * @param array $purchaseData
     * @param array $purchaseItems
     * @return array<string, mixed>
     * @throws ValidationException
     */
    private function calculateTotals(array $purchaseData, array $purchaseItems): array
    {
        $subtotal = round(array_sum(array_column($purchaseItems, 'line_total')), 2);
        $discountType = (int)($purchaseData['discount_type'] ?? OrderConstant::DISCOUNT_TYPE_AMOUNT);
        $discountValue = round((float)($purchaseData['discount_value'] ?? 0), 2);
        $deliveryFee = round((float)($purchaseData['delivery_fee'] ?? 0), 2);

        if ($discountType === OrderConstant::DISCOUNT_TYPE_PERCENTAGE) {
            if ($discountValue > 100) {
                throw ValidationException::withMessages([
                    'discount_value' => 'The discount can\'t be more than 100%.',
                ]);
            }

            $discount = round($subtotal * $discountValue / 100, 2);

        } else {
            if ($discountValue > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_value' => 'The discount can\'t be more than the items total.',
                ]);
            }

            $discount = $discountValue;
        }

        return [
            'subtotal' => $subtotal,
            'discount_type' => $discountType,
            'discount_value' => $discountValue,
            'discount' => $discount,
            'delivery_fee' => $deliveryFee,
            'total' => round($subtotal - $discount + $deliveryFee, 2),
        ];
    }
}
