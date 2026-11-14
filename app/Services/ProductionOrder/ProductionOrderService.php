<?php

namespace App\Services\ProductionOrder;

use App\Constants\OrderConstant;
use App\Constants\ProductionOrderConstant;
use App\Constants\RawMaterialMovementConstant;
use App\Constants\StockMovementConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderItem;
use App\Repositories\Order\OrderRepository;
use App\Repositories\ProductionOrder\ProductionOrderRepository;
use App\Repositories\ProductVariant\ProductVariantRepository;
use App\Repositories\RawMaterial\RawMaterialRepository;
use App\Services\CostType\CostTypeService;
use App\Services\Order\OrderService;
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

class ProductionOrderService
{
    protected ProductionOrderRepository $productionOrderRepository;
    protected ProductVariantRepository $productVariantRepository;
    protected RawMaterialRepository $rawMaterialRepository;
    protected OrderRepository $orderRepository;
    protected StockMovementService $stockMovementService;
    protected RawMaterialMovementService $rawMaterialMovementService;
    protected CostTypeService $costTypeService;
    protected OrderService $orderService;

    /**
     * @param ProductionOrderRepository $productionOrderRepository
     * @param ProductVariantRepository $productVariantRepository
     * @param RawMaterialRepository $rawMaterialRepository
     * @param OrderRepository $orderRepository
     * @param StockMovementService $stockMovementService
     * @param RawMaterialMovementService $rawMaterialMovementService
     * @param CostTypeService $costTypeService
     * @param OrderService $orderService
     */
    public function __construct(
        ProductionOrderRepository  $productionOrderRepository,
        ProductVariantRepository   $productVariantRepository,
        RawMaterialRepository      $rawMaterialRepository,
        OrderRepository            $orderRepository,
        StockMovementService       $stockMovementService,
        RawMaterialMovementService $rawMaterialMovementService,
        CostTypeService            $costTypeService,
        OrderService               $orderService
    )
    {
        $this->orderService = $orderService;
        $this->costTypeService = $costTypeService;
        $this->productionOrderRepository = $productionOrderRepository;
        $this->productVariantRepository = $productVariantRepository;
        $this->rawMaterialRepository = $rawMaterialRepository;
        $this->orderRepository = $orderRepository;
        $this->stockMovementService = $stockMovementService;
        $this->rawMaterialMovementService = $rawMaterialMovementService;
    }

    /**
     *
     * Summary: Retrieve all production orders with pagination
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

            return $this->productionOrderRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching production orders-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific production order by ID, with its product, customer order and
     * raw materials
     *
     * @param int $productionOrderId
     * @return ProductionOrder
     * @throws Exception
     */
    public function show(int $productionOrderId): ProductionOrder
    {
        try {
            $productionOrder = $this->productionOrderRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                productionOrderId: $productionOrderId
            );

            $productionOrder->load([
                'productVariant:id,product_id,sku,name,image,stock_quantity,average_cost,deleted_at',
                'productVariant.product:id,code,name,unit,is_manufacturable,deleted_at',
                'order:id,code,customer_id,status,deleted_at',
                'order.customer:id,code,name',
                'items.rawMaterial:id,code,name,unit,stock_quantity,average_cost,is_active,deleted_at',
                'costs.costType:id,name,is_active,deleted_at',
                'createdBy:id,name',
                'updatedBy:id,name',
            ]);

            return $productionOrder;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a production order-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new production order as a draft, in progress (raw materials taken out of
     * stock) or completed at once (finished products added to stock too)
     *
     * @param array $productionOrderData
     * @return ProductionOrder
     * @throws Throwable
     */
    public function store(array $productionOrderData): ProductionOrder
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();
            $status = (int)($productionOrderData['status'] ?? ProductionOrderConstant::STATUS_DRAFT);

            $this->ensureManufacturableVariant(
                tenantId: $tenantId,
                productVariantId: (int)$productionOrderData['product_variant_id']
            );

            $this->ensureRawMaterials(
                tenantId: $tenantId,
                productionItems: $productionOrderData['production_items']
            );

            $this->costTypeService->ensureUsable(
                tenantId: $tenantId,
                costLines: $productionOrderData['production_costs'] ?? [],
                field: 'production_costs'
            );

            if (!empty($productionOrderData['order_id'])) {
                $this->ensureLinkableOrder(
                    tenantId: $tenantId,
                    orderId: (int)$productionOrderData['order_id']
                );
            }

            $productionOrderData['tenant_id'] = $tenantId;
            $productionOrderData['status'] = ProductionOrderConstant::STATUS_DRAFT;
            $productionOrderData['quantity'] = round((float)$productionOrderData['quantity'], 3);
            $productionOrderData['other_cost'] = $this->otherCost(
                productionCosts: $productionOrderData['production_costs'] ?? [],
                quantity: $productionOrderData['quantity']
            );
            $productionOrderData['created_by'] = Auth::id() ?? null;

            $productionOrder = $this->productionOrderRepository->store($productionOrderData);

            $this->productionOrderRepository->replaceItems($productionOrder, $productionOrderData['production_items']);
            $this->productionOrderRepository->replaceCosts($productionOrder, $productionOrderData['production_costs'] ?? []);

            if ($status !== ProductionOrderConstant::STATUS_DRAFT) {
                $productionOrder = $this->moveToStatus(
                    productionOrder: $productionOrder,
                    toStatus: $status
                );
            }

            DB::commit();

            return $productionOrder;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a production order-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update a draft production order and replace its raw material lines
     *
     * @param int $productionOrderId
     * @param array $productionOrderData
     * @return ProductionOrder
     * @throws Throwable
     */
    public function update(int $productionOrderId, array $productionOrderData): ProductionOrder
    {
        try {
            DB::beginTransaction();

            $productionOrder = $this->productionOrderRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                productionOrderId: $productionOrderId
            );

            if (!in_array($productionOrder->status, ProductionOrderConstant::EDITABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'A ' . strtolower($productionOrder->status_label) . ' production order can\'t be '
                        . 'edited.',
                ]);
            }

            if ((int)$productionOrderData['product_variant_id'] !== $productionOrder->product_variant_id) {
                $this->ensureManufacturableVariant(
                    tenantId: $productionOrder->tenant_id,
                    productVariantId: (int)$productionOrderData['product_variant_id']
                );
            }

            $this->ensureRawMaterials(
                tenantId: $productionOrder->tenant_id,
                productionItems: $productionOrderData['production_items']
            );

            $this->costTypeService->ensureUsable(
                tenantId: $productionOrder->tenant_id,
                costLines: $productionOrderData['production_costs'] ?? [],
                field: 'production_costs'
            );

            $orderId = !empty($productionOrderData['order_id']) ? (int)$productionOrderData['order_id'] : null;

            if ($orderId && $orderId !== $productionOrder->order_id) {
                $this->ensureLinkableOrder(
                    tenantId: $productionOrder->tenant_id,
                    orderId: $orderId
                );
            }

            $productionOrderData['order_id'] = $orderId;
            $productionOrderData['quantity'] = round((float)$productionOrderData['quantity'], 3);
            $productionOrderData['other_cost'] = $this->otherCost(
                productionCosts: $productionOrderData['production_costs'] ?? [],
                quantity: $productionOrderData['quantity']
            );
            $productionOrderData['planned_date'] = $productionOrderData['planned_date'] ?? null;
            $productionOrderData['remarks'] = $productionOrderData['remarks'] ?? null;
            $productionOrderData['updated_by'] = Auth::id() ?? null;

            $productionOrder = $this->productionOrderRepository->update($productionOrder, $productionOrderData);

            $this->productionOrderRepository->replaceItems($productionOrder, $productionOrderData['production_items']);
            $this->productionOrderRepository->replaceCosts($productionOrder, $productionOrderData['production_costs'] ?? []);

            DB::commit();

            return $productionOrder;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the production order-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete a draft or cancelled production order (it holds no stock)
     *
     * @param int $productionOrderId
     * @return bool
     * @throws Throwable
     */
    public function destroy(int $productionOrderId): bool
    {
        try {
            DB::beginTransaction();

            $productionOrder = $this->productionOrderRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                productionOrderId: $productionOrderId
            );

            if (!in_array($productionOrder->status, ProductionOrderConstant::DELETABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'A ' . strtolower($productionOrder->status_label) . ' production order can\'t be '
                        . 'deleted. Cancel it first.',
                ]);
            }

            $deleted = $this->productionOrderRepository->destroy($productionOrder);

            DB::commit();

            return $deleted;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while deleting the production order-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Move the production order to another status (ProductionOrderConstant::TRANSITIONS)
     *
     * @param int $productionOrderId
     * @param array $productionOrderData
     * @return ProductionOrder
     * @throws Throwable
     */
    public function updateStatus(int $productionOrderId, array $productionOrderData): ProductionOrder
    {
        try {
            DB::beginTransaction();

            $productionOrder = $this->productionOrderRepository->showForUpdate(
                tenantId: TenantContextHelper::requireTenantId(),
                productionOrderId: $productionOrderId
            );

            $productionOrder = $this->moveToStatus(
                productionOrder: $productionOrder,
                toStatus: (int)$productionOrderData['status']
            );

            DB::commit();

            return $productionOrder;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the production order status-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Apply a status change and its stock movements. Starting takes the raw materials out
     * of stock at their average cost; completing (starting first if needed) adds the finished
     * products at (materials + cost lines + extra costs) per unit, which feeds the product's average cost; cancelling
     * takes the finished products back out (refused if they have since been sold) and puts the
     * raw materials back at the cost they left at. Runs inside the caller's transaction
     *
     * @param ProductionOrder $productionOrder
     * @param int $toStatus
     * @return ProductionOrder
     * @throws Exception
     */
    private function moveToStatus(ProductionOrder $productionOrder, int $toStatus): ProductionOrder
    {
        $fromStatus = $productionOrder->status;

        if (!in_array($toStatus, ProductionOrderConstant::TRANSITIONS[$fromStatus] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => 'A ' . strtolower($productionOrder->status_label) . ' production order can\'t be marked '
                    . strtolower(ProductionOrderConstant::STATUSES[$toStatus]) . '.',
            ]);
        }

        $productionOrderData = [
            'status' => $toStatus,
            'updated_by' => Auth::id() ?? null,
        ];

        // Lock the finished product before the raw materials, the same order purchases lock them in
        if ($toStatus === ProductionOrderConstant::STATUS_COMPLETED
            || $fromStatus === ProductionOrderConstant::STATUS_COMPLETED) {
            $this->lockProductVariant($productionOrder);
        }

        if ($fromStatus === ProductionOrderConstant::STATUS_DRAFT && $toStatus !== ProductionOrderConstant::STATUS_CANCELLED) {
            $productionOrderData['material_cost'] = $this->issueMaterials($productionOrder);
            $productionOrderData['started_at'] = now();
        }

        if ($toStatus === ProductionOrderConstant::STATUS_COMPLETED) {
            $materialCost = (float)($productionOrderData['material_cost'] ?? $productionOrder->material_cost);
            $totalCost = round($materialCost + (float)$productionOrder->other_cost, 2);
            $unitCost = round($totalCost / (float)$productionOrder->quantity, 4);

            $this->moveFinishedStock(
                productionOrder: $productionOrder,
                type: StockMovementConstant::TYPE_PRODUCTION,
                unitCost: $unitCost
            );

            $productionOrderData['total_cost'] = $totalCost;
            $productionOrderData['unit_cost'] = $unitCost;
            $productionOrderData['completed_at'] = now();
        }

        if ($toStatus === ProductionOrderConstant::STATUS_CANCELLED) {
            if ($fromStatus === ProductionOrderConstant::STATUS_COMPLETED) {
                $this->moveFinishedStock(
                    productionOrder: $productionOrder,
                    type: StockMovementConstant::TYPE_PRODUCTION_RETURN,
                    unitCost: (float)$productionOrder->unit_cost
                );
            }

            if (in_array($fromStatus, ProductionOrderConstant::MATERIALS_ISSUED_STATUSES, true)) {
                $this->returnMaterials($productionOrder);
            }
        }

        $productionOrder = $this->productionOrderRepository->update($productionOrder, $productionOrderData);

        $orderNote = $this->syncLinkedOrder(
            productionOrder: $productionOrder,
            fromStatus: $fromStatus,
            toStatus: $toStatus
        );

        // Not a column: tells the user what happened to the linked customer order
        $productionOrder->setAttribute('order_note', $orderNote);

        return $productionOrder;
    }

    /**
     *
     * Summary: Move the linked customer order along with its production. Starting moves a
     * confirmed order to in production (a pending one holds no stock, so it stays pending).
     * Completing the order's last unfinished production confirms a pending order (taking the
     * finished stock) and marks it ready to dispatch. A step the order can't take (not enough
     * stock for its other items, a courier order not booked yet) is skipped and returned as a note;
     * it never stops the production. Returns a note for the user, or null
     *
     * @param ProductionOrder $productionOrder
     * @param int $fromStatus
     * @param int $toStatus
     * @return string|null
     * @throws Exception
     */
    private function syncLinkedOrder(ProductionOrder $productionOrder, int $fromStatus, int $toStatus): string|null
    {
        if (!$productionOrder->order_id || $toStatus === ProductionOrderConstant::STATUS_CANCELLED) {
            return null;
        }

        try {
            $order = $this->orderRepository->show(
                tenantId: $productionOrder->tenant_id,
                orderId: $productionOrder->order_id
            );

        } catch (ModelNotFoundException) {
            return null;
        }

        $remarks = 'Production ' . $productionOrder->code . ' '
            . strtolower(ProductionOrderConstant::STATUSES[$toStatus]);

        if ($toStatus === ProductionOrderConstant::STATUS_IN_PROGRESS) {
            if ($order->status !== OrderConstant::STATUS_CONFIRMED) {
                return null;
            }

            return $this->moveLinkedOrder($order->id, OrderConstant::STATUS_IN_PRODUCTION, $remarks)
                ?? 'Order ' . $order->code . ' is now in production.';
        }

        $unfinished = $this->productionOrderRepository->countUnfinishedForOrder(
            orderId: $order->id,
            exceptProductionOrderId: $productionOrder->id
        );

        if ($unfinished > 0) {
            return 'Order ' . $order->code . ' is waiting for ' . $unfinished . ' more production '
                . ($unfinished === 1 ? 'order' : 'orders') . '.';
        }

        if ($order->status === OrderConstant::STATUS_PENDING) {
            $problem = $this->moveLinkedOrder($order->id, OrderConstant::STATUS_CONFIRMED, $remarks);

            if ($problem) {
                return 'Order ' . $order->code . ' is still pending: ' . $problem;
            }
        } elseif (!in_array($order->status, [OrderConstant::STATUS_CONFIRMED, OrderConstant::STATUS_IN_PRODUCTION], true)) {
            return null;
        }

        $problem = $this->moveLinkedOrder($order->id, OrderConstant::STATUS_READY_TO_DISPATCH, $remarks);

        return $problem
            ? 'Order ' . $order->code . ' is confirmed, but not ready to dispatch yet: ' . $problem
            : 'Order ' . $order->code . ' is ready to dispatch.';
    }

    /**
     *
     * Summary: Move a customer order to a status through OrderService (stock, history and courier
     * rules included). Returns why it couldn't, or null when it moved
     *
     * @param int $orderId
     * @param int $toStatus
     * @param string $remarks
     * @return string|null
     * @throws Exception
     */
    private function moveLinkedOrder(int $orderId, int $toStatus, string $remarks): string|null
    {
        try {
            $this->orderService->updateStatus($orderId, [
                'status' => $toStatus,
                'remarks' => $remarks,
            ]);

            return null;

        } catch (ValidationException $exception) {
            return collect($exception->errors())->flatten()->first();
        }
    }

    /**
     *
     * Summary: Take the order's raw materials out of stock at their current average cost, save the
     * cost on each line and return the total. Raw materials are locked in ID order
     *
     * @param ProductionOrder $productionOrder
     * @return float
     * @throws Exception
     */
    private function issueMaterials(ProductionOrder $productionOrder): float
    {
        $productionOrderItems = $this->productionOrderRepository->itemsFor($productionOrder->id);

        $rawMaterials = $this->rawMaterialRepository->findMany(
            tenantId: $productionOrder->tenant_id,
            rawMaterialIds: $productionOrderItems->pluck('raw_material_id')->all()
        )->keyBy('id');

        $materialCost = 0;

        foreach ($productionOrderItems->sortBy('raw_material_id') as $productionOrderItem) {
            $rawMaterial = $rawMaterials->get($productionOrderItem->raw_material_id);

            if (!$rawMaterial || $rawMaterial->trashed()) {
                throw ValidationException::withMessages([
                    'status' => ($rawMaterial->name ?? 'A raw material') . ' on this production order has been '
                        . 'deleted. Edit the order and remove it.',
                ]);
            }

            $rawMaterialMovement = $this->moveItemStock(
                productionOrderItem: $productionOrderItem,
                store: fn() => $this->rawMaterialMovementService->store([
                    'raw_material_id' => $productionOrderItem->raw_material_id,
                    'type' => RawMaterialMovementConstant::TYPE_PRODUCTION,
                    'quantity' => -(float)$productionOrderItem->quantity,
                    'reference_type' => ProductionOrder::class,
                    'reference_id' => $productionOrder->id,
                    'remarks' => 'Used in production ' . $productionOrder->code,
                ])
            );

            $productionOrderItem = $this->productionOrderRepository->updateItemCost(
                productionOrderItem: $productionOrderItem,
                unitCost: (float)$rawMaterialMovement->unit_cost
            );

            $materialCost += (float)$productionOrderItem->total_cost;
        }

        return round($materialCost, 2);
    }

    /**
     *
     * Summary: Put the order's raw materials back into stock at the cost they were issued at, so
     * their average cost goes back to what it was
     *
     * @param ProductionOrder $productionOrder
     * @return void
     * @throws Exception
     */
    private function returnMaterials(ProductionOrder $productionOrder): void
    {
        $productionOrderItems = $this->productionOrderRepository->itemsFor($productionOrder->id);

        foreach ($productionOrderItems->sortBy('raw_material_id') as $productionOrderItem) {
            $this->moveItemStock(
                productionOrderItem: $productionOrderItem,
                store: fn() => $this->rawMaterialMovementService->store([
                    'raw_material_id' => $productionOrderItem->raw_material_id,
                    'type' => RawMaterialMovementConstant::TYPE_PRODUCTION_RETURN,
                    'quantity' => (float)$productionOrderItem->quantity,
                    'unit_cost' => $productionOrderItem->unit_cost,
                    'reference_type' => ProductionOrder::class,
                    'reference_id' => $productionOrder->id,
                    'remarks' => 'Production cancelled: ' . $productionOrder->code,
                ])
            );
        }
    }

    /**
     *
     * Summary: Add the finished products to stock (TYPE_PRODUCTION) or take them back out
     * (TYPE_PRODUCTION_RETURN) at the batch's unit cost
     *
     * @param ProductionOrder $productionOrder
     * @param int $type
     * @param float $unitCost
     * @return void
     * @throws ValidationException
     */
    private function moveFinishedStock(ProductionOrder $productionOrder, int $type, float $unitCost): void
    {
        $isAdding = $type === StockMovementConstant::TYPE_PRODUCTION;

        try {
            $this->stockMovementService->store([
                'product_variant_id' => $productionOrder->product_variant_id,
                'type' => $type,
                'quantity' => ($isAdding ? 1 : -1) * (float)$productionOrder->quantity,
                'unit_cost' => $unitCost,
                'reference_type' => ProductionOrder::class,
                'reference_id' => $productionOrder->id,
                'remarks' => ($isAdding ? 'Made in production ' : 'Production cancelled: ') . $productionOrder->code,
            ]);

        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();

            throw ValidationException::withMessages([
                'status' => $isAdding
                    ? $message
                    : 'The finished products can\'t be taken back out of stock. ' . $message,
            ]);

        } catch (ModelNotFoundException) {
            throw ValidationException::withMessages([
                'status' => 'The product on this production order no longer exists.',
            ]);
        }
    }

    /**
     *
     * Summary: Record one raw material line's stock movement, reporting a stock or missing-item
     * problem on the status field
     *
     * @param ProductionOrderItem $productionOrderItem
     * @param callable $store
     * @return mixed
     * @throws ValidationException
     */
    private function moveItemStock(ProductionOrderItem $productionOrderItem, callable $store): mixed
    {
        try {
            return $store();

        } catch (ValidationException $exception) {
            throw ValidationException::withMessages([
                'status' => collect($exception->errors())->flatten()->first(),
            ]);

        } catch (ModelNotFoundException) {
            throw ValidationException::withMessages([
                'status' => 'A raw material on this production order no longer exists.',
            ]);
        }
    }

    /**
     *
     * Summary: Lock the product variant being made until the transaction ends. A deleted product
     * can't be completed
     *
     * @param ProductionOrder $productionOrder
     * @return void
     * @throws Exception
     */
    private function lockProductVariant(ProductionOrder $productionOrder): void
    {
        try {
            $this->productVariantRepository->showForUpdate(
                tenantId: $productionOrder->tenant_id,
                productVariantId: $productionOrder->product_variant_id,
                withTrashed: $productionOrder->status === ProductionOrderConstant::STATUS_COMPLETED
            );

        } catch (ModelNotFoundException) {
            throw ValidationException::withMessages([
                'status' => 'The product on this production order has been deleted.',
            ]);
        }
    }

    /**
     *
     * Summary: What the batch's cost lines and extra costs add up to: each cost line's amount per
     * unit times the quantity, plus each extra cost
     *
     * @param array $productionCosts
     * @param float $quantity
     * @return float
     */
    private function otherCost(array $productionCosts, float $quantity): float
    {
        $total = 0;

        foreach ($productionCosts as $productionCostData) {
            $amount = round((float)$productionCostData['amount'], 2);

            $total += (int)$productionCostData['type'] === ProductionOrderConstant::COST_PER_UNIT
                ? round($amount * $quantity, 2)
                : $amount;
        }

        return round($total, 2);
    }

    /**
     *
     * Summary: The variant must exist and belong to a product marked as manufactured
     *
     * @param int $tenantId
     * @param int $productVariantId
     * @return void
     * @throws Exception
     */
    private function ensureManufacturableVariant(int $tenantId, int $productVariantId): void
    {
        $productVariant = $this->productVariantRepository->findMany(
            tenantId: $tenantId,
            productVariantIds: [$productVariantId]
        )->first();

        if (!$productVariant || $productVariant->trashed() || !$productVariant->product
            || $productVariant->product->trashed()) {
            throw ValidationException::withMessages([
                'product_variant_id' => 'Select a product.',
            ]);
        }

        if (!$productVariant->product->is_manufacturable) {
            throw ValidationException::withMessages([
                'product_variant_id' => $productVariant->product->name . ' is not a manufactured product. '
                    . 'Tick "Manufactured" on the product first.',
            ]);
        }
    }

    /**
     *
     * Summary: Every line must be one of the tenant's raw materials that hasn't been deleted (an
     * inactive one can still be used)
     *
     * @param int $tenantId
     * @param array $productionItems
     * @return void
     * @throws Exception
     */
    private function ensureRawMaterials(int $tenantId, array $productionItems): void
    {
        $productionItems = array_values($productionItems);

        $rawMaterials = $this->rawMaterialRepository->findMany(
            tenantId: $tenantId,
            rawMaterialIds: array_column($productionItems, 'raw_material_id')
        )->keyBy('id');

        foreach ($productionItems as $index => $productionItemData) {
            $rawMaterial = $rawMaterials->get((int)$productionItemData['raw_material_id']);

            if (!$rawMaterial) {
                throw ValidationException::withMessages([
                    'production_items.' . $index . '.raw_material_id' => 'Select a raw material.',
                ]);
            }

            if ($rawMaterial->trashed()) {
                throw ValidationException::withMessages([
                    'production_items.' . $index . '.raw_material_id' => $rawMaterial->name
                        . ' has been deleted. Remove it from the production order.',
                ]);
            }
        }
    }

    /**
     *
     * Summary: A linked customer order must be the tenant's and still waiting to be made
     * (ProductionOrderConstant::LINKABLE_ORDER_STATUSES)
     *
     * @param int $tenantId
     * @param int $orderId
     * @return void
     * @throws Exception
     */
    private function ensureLinkableOrder(int $tenantId, int $orderId): void
    {
        try {
            $order = $this->orderRepository->show(
                tenantId: $tenantId,
                orderId: $orderId
            );

        } catch (ModelNotFoundException) {
            throw ValidationException::withMessages([
                'order_id' => 'Select a customer order.',
            ]);
        }

        if (!in_array($order->status, ProductionOrderConstant::LINKABLE_ORDER_STATUSES, true)) {
            throw ValidationException::withMessages([
                'order_id' => 'Order ' . $order->code . ' is ' . strtolower($order->status_label)
                    . ', so production can\'t be linked to it.',
            ]);
        }
    }
}
