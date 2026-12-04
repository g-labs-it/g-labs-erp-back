<?php

namespace App\Services\ProductionOrder;

use App\Constants\OrderConstant;
use App\Constants\ProductionOrderConstant;
use App\Constants\RawMaterialMovementConstant;
use App\Constants\TenantSettingConstant;
use App\Constants\StockMovementConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderCost;
use App\Models\ProductionOrderItem;
use App\Repositories\Order\OrderRepository;
use App\Repositories\ProductionOrder\ProductionOrderRepository;
use App\Repositories\ProductVariant\ProductVariantRepository;
use App\Repositories\RawMaterial\RawMaterialRepository;
use App\Services\CostType\CostTypeService;
use App\Services\Order\OrderService;
use App\Services\RawMaterialMovement\RawMaterialMovementService;
use App\Services\StockMovement\StockMovementService;
use App\Services\Supplier\SupplierService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Arr;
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
    protected SupplierService $supplierService;

    /**
     * @param ProductionOrderRepository $productionOrderRepository
     * @param ProductVariantRepository $productVariantRepository
     * @param RawMaterialRepository $rawMaterialRepository
     * @param OrderRepository $orderRepository
     * @param StockMovementService $stockMovementService
     * @param RawMaterialMovementService $rawMaterialMovementService
     * @param CostTypeService $costTypeService
     * @param OrderService $orderService
     * @param SupplierService $supplierService
     */
    public function __construct(
        ProductionOrderRepository  $productionOrderRepository,
        ProductVariantRepository   $productVariantRepository,
        RawMaterialRepository      $rawMaterialRepository,
        OrderRepository            $orderRepository,
        StockMovementService       $stockMovementService,
        RawMaterialMovementService $rawMaterialMovementService,
        CostTypeService            $costTypeService,
        OrderService               $orderService,
        SupplierService            $supplierService
    )
    {
        $this->supplierService = $supplierService;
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
     * Summary: Retrieve a specific production order by ID
     *
     * @param int $productionOrderId
     * @return ProductionOrder
     * @throws Exception
     */
    public function show(int $productionOrderId): ProductionOrder
    {
        try {
            $productionOrder = $this->productionOrderRepository->show(
                TenantContextHelper::requireTenantId(),
                $productionOrderId
            );

            $productionOrder->load([
                'productVariant:id,product_id,sku,name,image,stock_quantity,average_cost,deleted_at',
                'productVariant.product:id,code,name,unit,is_manufacturable,deleted_at',
                'order:id,code,customer_id,status,delivery_method,delivery_date,deleted_at',
                'order.customer:id,code,name',
                'items.rawMaterial:id,code,name,unit,stock_quantity,average_cost,is_active,deleted_at',
                'costs.costType:id,name,is_active,deleted_at',
                'costs.supplier:id,code,name,phone,is_active,deleted_at',
                'costs.supplierBill:id,code,status,payment_status',
                'extraCosts',
                'receipts.createdBy:id,name',
                'materialReturns.rawMaterial:id,code,name,unit,deleted_at',
                'materialReturns.createdBy:id,name',
                'createdBy:id,name',
                'updatedBy:id,name',
            ]);

            $productionOrder->setAttribute('supplier_summary', $this->supplierSummary($productionOrder));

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
     * Summary: Store a new production order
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
                $tenantId,
                (int)$productionOrderData['product_variant_id']
            );

            $this->ensureRawMaterials(
                $tenantId,
                $productionOrderData['production_items']
            );

            $this->costTypeService->ensureUsable(
                $tenantId,
                $productionOrderData['production_costs'] ?? [],
                'production_costs'
            );

            $this->supplierService->ensureStepSuppliers(
                $tenantId,
                $productionOrderData['production_costs'] ?? [],
                'production_costs',
                []
            );

            $this->ensureStepQuantities(
                $productionOrderData['production_costs'] ?? [],
                round((float)$productionOrderData['quantity'], 3)
            );

            if (!empty($productionOrderData['order_id'])) {
                $this->ensureLinkableOrder(
                    $tenantId,
                    (int)$productionOrderData['order_id']
                );
            }

            $productionOrderData['tenant_id'] = $tenantId;
            $productionOrderData['status'] = ProductionOrderConstant::STATUS_DRAFT;
            $productionOrderData['quantity'] = round((float)$productionOrderData['quantity'], 3);
            $productionOrderData['other_cost'] = $this->otherCost(
                $productionOrderData['production_costs'] ?? [],
                $productionOrderData['production_extras'] ?? [],
                $productionOrderData['quantity']
            );
            $productionOrderData['created_by'] = Auth::id() ?? null;

            $productionOrder = $this->productionOrderRepository->store($productionOrderData);

            $this->productionOrderRepository->replaceItems($productionOrder, $productionOrderData['production_items']);
            $this->productionOrderRepository->replaceCosts(
                $productionOrder,
                $productionOrderData['production_costs'] ?? []
            );
            $this->productionOrderRepository->replaceExtraCosts(
                $productionOrder,
                $productionOrderData['production_extras'] ?? []
            );

            if ($status !== ProductionOrderConstant::STATUS_DRAFT) {
                $productionOrder = $this->moveToStatus(
                    $productionOrder,
                    $status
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
     * Summary: Update the production order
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
                TenantContextHelper::requireTenantId(),
                $productionOrderId
            );

            if (!in_array($productionOrder->status, ProductionOrderConstant::EDITABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'A ' . strtolower($productionOrder->status_label) . ' production order can\'t be '
                        . 'edited.',
                ]);
            }

            if ($productionOrder->status === ProductionOrderConstant::STATUS_IN_PROGRESS) {
                $productionOrder = $this->updateInProgress($productionOrder, $productionOrderData);

                DB::commit();

                return $productionOrder;
            }

            if ((int)$productionOrderData['product_variant_id'] !== $productionOrder->product_variant_id) {
                $this->ensureManufacturableVariant(
                    $productionOrder->tenant_id,
                    (int)$productionOrderData['product_variant_id']
                );
            }

            $this->ensureRawMaterials(
                $productionOrder->tenant_id,
                $productionOrderData['production_items']
            );

            $this->costTypeService->ensureUsable(
                $productionOrder->tenant_id,
                $productionOrderData['production_costs'] ?? [],
                'production_costs'
            );

            $this->supplierService->ensureStepSuppliers(
                $productionOrder->tenant_id,
                $productionOrderData['production_costs'] ?? [],
                'production_costs',
                $this->productionOrderRepository->costsFor($productionOrder->id)
                    ->pluck('supplier_id')->filter()->unique()->values()->all()
            );

            $this->ensureStepQuantities(
                $productionOrderData['production_costs'] ?? [],
                round((float)$productionOrderData['quantity'], 3)
            );

            $orderId = !empty($productionOrderData['order_id']) ? (int)$productionOrderData['order_id'] : null;

            if ($orderId && $orderId !== $productionOrder->order_id) {
                $this->ensureLinkableOrder(
                    $productionOrder->tenant_id,
                    $orderId
                );
            }

            $productionOrderData['order_id'] = $orderId;
            $productionOrderData['quantity'] = round((float)$productionOrderData['quantity'], 3);
            $productionOrderData['other_cost'] = $this->otherCost(
                $productionOrderData['production_costs'] ?? [],
                $productionOrderData['production_extras'] ?? [],
                $productionOrderData['quantity']
            );
            $productionOrderData['planned_date'] = $productionOrderData['planned_date'] ?? null;
            $productionOrderData['remarks'] = $productionOrderData['remarks'] ?? null;
            $productionOrderData['updated_by'] = Auth::id() ?? null;

            $productionOrder = $this->productionOrderRepository->update($productionOrder, $productionOrderData);

            $this->productionOrderRepository->replaceItems($productionOrder, $productionOrderData['production_items']);
            $this->productionOrderRepository->replaceCosts(
                $productionOrder,
                $productionOrderData['production_costs'] ?? []
            );
            $this->productionOrderRepository->replaceExtraCosts(
                $productionOrder,
                $productionOrderData['production_extras'] ?? []
            );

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
     * Summary: Delete the production order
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
                TenantContextHelper::requireTenantId(),
                $productionOrderId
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
     * Summary: Edit a production order in progress. The product and linked order stay; the quantity can
     * change but not below what was received. Issued raw materials can only go up (the extra and any new
     * line are issued now at their current average cost; less goes back through Return unused). Steps not
     * done and not on a supplier bill can be changed, split, added or removed; the others stay as they
     * are. Runs inside the caller's transaction, with the production order locked
     *
     * @param ProductionOrder $productionOrder
     * @param array $productionOrderData
     * @return ProductionOrder
     * @throws Throwable
     */
    private function updateInProgress(ProductionOrder $productionOrder, array $productionOrderData): ProductionOrder
    {
        if ((int)$productionOrderData['product_variant_id'] !== $productionOrder->product_variant_id) {
            throw ValidationException::withMessages([
                'product_variant_id' => 'The product can\'t be changed once production has started.',
            ]);
        }

        $orderId = !empty($productionOrderData['order_id']) ? (int)$productionOrderData['order_id'] : null;

        if ($orderId !== $productionOrder->order_id) {
            throw ValidationException::withMessages([
                'order_id' => 'The customer order can\'t be changed once production has started.',
            ]);
        }

        $quantity = round((float)$productionOrderData['quantity'], 3);

        if ($quantity < (float)$productionOrder->received_quantity) {
            throw ValidationException::withMessages([
                'quantity' => $this->formatQuantity((float)$productionOrder->received_quantity)
                    . ' have already been received, so the quantity can\'t be less.',
            ]);
        }

        $productionCosts = $this->inProgressCosts($productionOrder, $productionOrderData['production_costs'] ?? []);

        $this->costTypeService->ensureUsable(
            $productionOrder->tenant_id,
            $productionCosts,
            'production_costs'
        );

        $this->supplierService->ensureStepSuppliers(
            $productionOrder->tenant_id,
            $productionCosts,
            'production_costs',
            $this->productionOrderRepository->costsFor($productionOrder->id)
                ->pluck('supplier_id')->filter()->unique()->values()->all()
        );

        $this->ensureStepQuantities($productionCosts, $quantity);

        $productionOrder = $this->productionOrderRepository->update($productionOrder, [
            'quantity' => $quantity,
            'other_cost' => $this->otherCost(
                $productionCosts,
                $productionOrderData['production_extras'] ?? [],
                $quantity
            ),
            'planned_date' => $productionOrderData['planned_date'] ?? null,
            'remarks' => $productionOrderData['remarks'] ?? null,
            'updated_by' => Auth::id() ?? null,
        ]);

        $addedCost = $this->issueMoreMaterials($productionOrder, $productionOrderData['production_items']);

        if ($addedCost > 0) {
            $productionOrder = $this->productionOrderRepository->update($productionOrder, [
                'material_cost' => round((float)$productionOrder->material_cost + $addedCost, 2),
                'updated_by' => Auth::id() ?? null,
            ]);
        }

        $this->productionOrderRepository->syncCosts($productionOrder, $productionCosts);
        $this->productionOrderRepository->replaceExtraCosts(
            $productionOrder,
            $productionOrderData['production_extras'] ?? []
        );

        return $productionOrder;
    }

    /**
     *
     * Summary: The steps of an edit to an order in progress: each line sent back with its `id` must be
     * the order's; a line marked done or on a supplier bill keeps its saved values (`locked`) and must
     * be sent back
     *
     * @param ProductionOrder $productionOrder
     * @param array $productionCosts
     * @return array
     * @throws Exception
     */
    private function inProgressCosts(ProductionOrder $productionOrder, array $productionCosts): array
    {
        $existingCosts = $this->productionOrderRepository->costsFor($productionOrder->id)->keyBy('id');
        $sentIds = [];
        $lines = [];

        foreach (array_values($productionCosts) as $index => $productionCostData) {
            if (empty($productionCostData['id'])) {
                $lines[] = Arr::except($productionCostData, ['id', 'locked']);
                continue;
            }

            $productionOrderCost = $existingCosts->get((int)$productionCostData['id']);

            if (!$productionOrderCost) {
                throw ValidationException::withMessages([
                    'production_costs.' . $index . '.cost_type_id' => 'This step is not on the production order.',
                ]);
            }

            $sentIds[$productionOrderCost->id] = true;

            $lines[] = $this->isLockedStep($productionOrderCost)
                ? [
                    'id' => $productionOrderCost->id,
                    'locked' => true,
                    'cost_type_id' => $productionOrderCost->cost_type_id,
                    'supplier_id' => $productionOrderCost->supplier_id,
                    'type' => $productionOrderCost->type,
                    'description' => $productionOrderCost->description,
                    'quantity' => $productionOrderCost->quantity,
                    'amount' => $productionOrderCost->type === ProductionOrderConstant::COST_PER_UNIT
                        ? $productionOrderCost->unit_amount
                        : $productionOrderCost->amount,
                ]
                : ['id' => $productionOrderCost->id] + Arr::except($productionCostData, ['locked']);
        }

        foreach ($existingCosts as $productionOrderCost) {
            if ($this->isLockedStep($productionOrderCost) && !isset($sentIds[$productionOrderCost->id])) {
                throw ValidationException::withMessages([
                    'production_costs' => $productionOrderCost->supplier_bill_id !== null
                        ? 'A step on a supplier bill can\'t be removed.'
                        : 'A step marked done can\'t be removed. Undo it first.',
                ]);
            }
        }

        return $lines;
    }

    /**
     *
     * Summary: A step that can't be changed any more: marked done, or on a supplier bill
     *
     * @param ProductionOrderCost $productionOrderCost
     * @return bool
     */
    private function isLockedStep(ProductionOrderCost $productionOrderCost): bool
    {
        return $productionOrderCost->done_date !== null || $productionOrderCost->supplier_bill_id !== null;
    }

    /**
     *
     * Summary: Save the raw material lines of an edit to an order in progress and issue what was added:
     * the rise on a line already issued and each new line, at the raw material's current average cost
     * (raw materials locked in ID order). Issued lines can't be lowered, swapped or removed. Returns the
     * cost added
     *
     * @param ProductionOrder $productionOrder
     * @param array $productionItems
     * @return float
     * @throws Throwable
     */
    private function issueMoreMaterials(ProductionOrder $productionOrder, array $productionItems): float
    {
        $productionItems = array_values($productionItems);
        $existingItems = $this->productionOrderRepository->itemsFor($productionOrder->id)->keyBy('id');
        $rawMaterials = $this->rawMaterialRepository->findMany(
            $productionOrder->tenant_id,
            array_merge(
                array_column($productionItems, 'raw_material_id'),
                $existingItems->pluck('raw_material_id')->all()
            )
        )->keyBy('id');
        $sentIds = [];
        $toIssue = [];

        foreach ($productionItems as $index => $productionItemData) {
            $rawMaterialId = (int)$productionItemData['raw_material_id'];
            $quantity = round((float)$productionItemData['quantity'], 3);
            $field = 'production_items.' . $index;

            if (!empty($productionItemData['id'])) {
                $productionOrderItem = $existingItems->get((int)$productionItemData['id']);

                if (!$productionOrderItem) {
                    throw ValidationException::withMessages([
                        $field . '.raw_material_id' => 'This raw material is not on the production order.',
                    ]);
                }

                $sentIds[$productionOrderItem->id] = true;

                if ($rawMaterialId !== $productionOrderItem->raw_material_id) {
                    throw ValidationException::withMessages([
                        $field . '.raw_material_id' => 'An issued raw material can\'t be swapped. Add the new one '
                            . 'and return what is unused of this one.',
                    ]);
                }

                $issued = round((float)$productionOrderItem->quantity, 3);

                if ($quantity < $issued) {
                    throw ValidationException::withMessages([
                        $field . '.quantity' => $this->formatQuantity($issued) . ' has already been issued. Use '
                            . 'Return unused to give some back.',
                    ]);
                }

                $this->productionOrderRepository->updateIssuedItem($productionOrderItem, ['position' => $index]);

                if ($quantity > $issued) {
                    $toIssue[] = [
                        'index' => $index,
                        'item' => $productionOrderItem,
                        'raw_material_id' => $rawMaterialId,
                        'quantity' => round($quantity - $issued, 3),
                    ];
                }

                continue;
            }

            $rawMaterial = $rawMaterials->get($rawMaterialId);

            if (!$rawMaterial) {
                throw ValidationException::withMessages([
                    $field . '.raw_material_id' => 'Select a raw material.',
                ]);
            }

            if ($rawMaterial->trashed()) {
                throw ValidationException::withMessages([
                    $field . '.raw_material_id' => $rawMaterial->name . ' has been deleted. Remove it from the '
                        . 'production order.',
                ]);
            }

            $toIssue[] = [
                'index' => $index,
                'item' => null,
                'raw_material_id' => $rawMaterialId,
                'quantity' => $quantity,
            ];
        }

        foreach ($existingItems as $productionOrderItem) {
            if (!isset($sentIds[$productionOrderItem->id])) {
                throw ValidationException::withMessages([
                    'production_items' => ($rawMaterials->get($productionOrderItem->raw_material_id)->name
                            ?? 'A raw material') . ' has already been issued, so it can\'t be removed. Use '
                        . 'Return unused instead.',
                ]);
            }
        }

        usort($toIssue, fn($a, $b) => $a['raw_material_id'] <=> $b['raw_material_id']);
        $addedCost = 0;

        foreach ($toIssue as $issue) {
            try {
                $rawMaterialMovement = $this->rawMaterialMovementService->store([
                    'raw_material_id' => $issue['raw_material_id'],
                    'type' => RawMaterialMovementConstant::TYPE_PRODUCTION,
                    'quantity' => -$issue['quantity'],
                    'reference_type' => ProductionOrder::class,
                    'reference_id' => $productionOrder->id,
                    'remarks' => 'Added to production ' . $productionOrder->code,
                ]);

            } catch (ValidationException $exception) {
                throw ValidationException::withMessages([
                    'production_items.' . $issue['index'] . '.quantity' => collect($exception->errors())
                        ->flatten()->first(),
                ]);

            } catch (ModelNotFoundException) {
                throw ValidationException::withMessages([
                    'production_items.' . $issue['index'] . '.raw_material_id' => 'Select a raw material.',
                ]);
            }

            $unitCost = (float)$rawMaterialMovement->unit_cost;
            $cost = round($issue['quantity'] * $unitCost, 2);
            $addedCost += $cost;

            if ($issue['item']) {
                $productionOrderItem = $issue['item'];
                $quantity = round((float)$productionOrderItem->quantity + $issue['quantity'], 3);
                $totalCost = round((float)$productionOrderItem->total_cost + $cost, 2);

                $this->productionOrderRepository->updateIssuedItem($productionOrderItem, [
                    'quantity' => $quantity,
                    'unit_cost' => round($totalCost / $quantity, 4),
                    'total_cost' => $totalCost,
                ]);

                continue;
            }

            $this->productionOrderRepository->storeIssuedItem($productionOrder, [
                'raw_material_id' => $issue['raw_material_id'],
                'quantity' => $issue['quantity'],
                'unit_cost' => $unitCost,
                'total_cost' => $cost,
                'position' => $issue['index'],
            ]);
        }

        return round($addedCost, 2);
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
                TenantContextHelper::requireTenantId(),
                $productionOrderId
            );

            $productionOrder = $this->moveToStatus(
                $productionOrder,
                (int)$productionOrderData['status'],
                (bool)($productionOrderData['receive_remaining'] ?? true)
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
     * Summary: Receive finished products for an order in progress (part of the batch finished, or
     * delivered back by the last supplier). They go into stock at the batch's remaining cost
     * spread over the units still to come. Receiving the last of the quantity completes the order
     *
     * @param int $productionOrderId
     * @param array $productionReceiptData
     * @return ProductionOrder
     * @throws Throwable
     */
    public function receive(int $productionOrderId, array $productionReceiptData): ProductionOrder
    {
        try {
            DB::beginTransaction();

            $productionOrder = $this->productionOrderRepository->showForUpdate(
                TenantContextHelper::requireTenantId(),
                $productionOrderId
            );

            if (!in_array($productionOrder->status, ProductionOrderConstant::RECEIVABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'quantity' => $productionOrder->status === ProductionOrderConstant::STATUS_DRAFT
                        ? 'Start the production order before receiving products.'
                        : 'A ' . strtolower($productionOrder->status_label) . ' production order can\'t receive '
                        . 'products.',
                ]);
            }

            $this->lockProductVariant($productionOrder);

            $productionOrder = $this->receiveProducts(
                $productionOrder,
                $productionReceiptData,
                'quantity'
            );

            if ($this->remainingQuantity($productionOrder) <= 0) {
                $productionOrder = $this->moveToStatus(
                    $productionOrder,
                    ProductionOrderConstant::STATUS_COMPLETED,
                    false
                );
            }

            DB::commit();

            return $productionOrder;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while receiving production products-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete a receipt recorded by mistake, while the order is still in progress. Its
     * products are taken back out of stock (refused if they have since been sold)
     *
     * @param int $productionOrderId
     * @param int $productionReceiptId
     * @return ProductionOrder
     * @throws Throwable
     */
    public function destroyReceipt(int $productionOrderId, int $productionReceiptId): ProductionOrder
    {
        try {
            DB::beginTransaction();

            $productionOrder = $this->productionOrderRepository->showForUpdate(
                TenantContextHelper::requireTenantId(),
                $productionOrderId
            );

            if (!in_array($productionOrder->status, ProductionOrderConstant::RECEIVABLE_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'status' => 'Receipts of a ' . strtolower($productionOrder->status_label) . ' production order '
                        . 'can\'t be deleted.',
                ]);
            }

            $productionReceipt = $this->productionOrderRepository->showReceipt(
                $productionOrder->id,
                $productionReceiptId
            );

            $this->lockProductVariant($productionOrder);

            $this->moveFinishedStock(
                $productionOrder,
                StockMovementConstant::TYPE_PRODUCTION_RETURN,
                (float)$productionReceipt->quantity,
                (float)$productionReceipt->unit_cost,
                'Receipt deleted: ' . $productionOrder->code
            );

            $this->productionOrderRepository->destroyReceipt($productionReceipt);

            $receivedQuantity = round(
                (float)$productionOrder->received_quantity - (float)$productionReceipt->quantity,
                3
            );

            $productionOrder = $this->productionOrderRepository->update($productionOrder, [
                'received_quantity' => max(0, $receivedQuantity),
                'received_cost' => max(
                    0,
                    round(
                        (float)$productionOrder->received_cost - (float)$productionReceipt->total_cost,
                        2
                    )
                ),
                'updated_by' => Auth::id() ?? null,
            ]);

            DB::commit();

            return $productionOrder;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while deleting the production receipt-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Put unused raw materials back into stock (returned by a supplier, or left over
     * in-house) at the cost they were issued at. This lowers the batch's cost: for the products
     * still to come while in progress, or the loss once completed
     *
     * @param int $productionOrderId
     * @param array $materialReturnData
     * @return ProductionOrder
     * @throws Throwable
     */
    public function returnUnusedMaterials(int $productionOrderId, array $materialReturnData): ProductionOrder
    {
        try {
            DB::beginTransaction();

            $productionOrder = $this->productionOrderRepository->showForUpdate(
                TenantContextHelper::requireTenantId(),
                $productionOrderId
            );

            if (!in_array($productionOrder->status, ProductionOrderConstant::MATERIAL_RETURN_STATUSES, true)) {
                throw ValidationException::withMessages([
                    'items' => $productionOrder->status === ProductionOrderConstant::STATUS_DRAFT
                        ? 'The raw materials of a draft haven\'t left stock yet.'
                        : 'Raw materials can\'t be returned to a cancelled production order.',
                ]);
            }

            $productionOrderItems = $this->productionOrderRepository->itemsFor($productionOrder->id)->keyBy('id');
            $returnLines = array_values($materialReturnData['items']);
            $returnedCost = 0;

            uasort($returnLines, fn($a, $b) => ($productionOrderItems->get((int)$a['production_order_item_id'])
                    ?->raw_material_id ?? 0)
                <=> ($productionOrderItems->get((int)$b['production_order_item_id'])?->raw_material_id ?? 0));

            foreach ($returnLines as $index => $returnLineData) {
                $productionOrderItem = $productionOrderItems->get((int)$returnLineData['production_order_item_id']);

                if (!$productionOrderItem) {
                    throw ValidationException::withMessages([
                        'items.' . $index . '.production_order_item_id' => 'This raw material is not on the order.',
                    ]);
                }

                $quantity = round((float)$returnLineData['quantity'], 3);
                $returnable = round(
                    (float)$productionOrderItem->quantity - (float)$productionOrderItem->returned_quantity,
                    3
                );

                if ($quantity > $returnable) {
                    throw ValidationException::withMessages([
                        'items.' . $index . '.quantity' => $returnable > 0
                            ? 'Only ' . $this->formatQuantity($returnable) . ' can be returned.'
                            : 'All of this raw material has already been returned.',
                    ]);
                }

                $unitCost = (float)$productionOrderItem->unit_cost;
                $totalCost = round($quantity * $unitCost, 2);

                $this->moveItemStock(
                    $productionOrderItem,
                    fn() => $this->rawMaterialMovementService->store([
                        'raw_material_id' => $productionOrderItem->raw_material_id,
                        'type' => RawMaterialMovementConstant::TYPE_PRODUCTION_UNUSED,
                        'quantity' => $quantity,
                        'unit_cost' => $unitCost,
                        'reference_type' => ProductionOrder::class,
                        'reference_id' => $productionOrder->id,
                        'remarks' => 'Returned unused from production ' . $productionOrder->code,
                    ])
                );

                $this->productionOrderRepository->storeMaterialReturn([
                    'tenant_id' => $productionOrder->tenant_id,
                    'production_order_id' => $productionOrder->id,
                    'production_order_item_id' => $productionOrderItem->id,
                    'raw_material_id' => $productionOrderItem->raw_material_id,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'total_cost' => $totalCost,
                    'returned_date' => $materialReturnData['returned_date'],
                    'remarks' => $materialReturnData['remarks'] ?? null,
                    'created_by' => Auth::id() ?? null,
                ]);

                $this->productionOrderRepository->updateItemReturnedQuantity(
                    $productionOrderItem,
                    (float)$productionOrderItem->returned_quantity + $quantity
                );

                $returnedCost += $totalCost;
            }

            $productionOrder = $this->productionOrderRepository->update($productionOrder, [
                'returned_material_cost' => round(
                    (float)$productionOrder->returned_material_cost + $returnedCost,
                    2
                ),
                'updated_by' => Auth::id() ?? null,
            ]);

            if ($productionOrder->status === ProductionOrderConstant::STATUS_COMPLETED) {
                $productionOrder = $this->productionOrderRepository->update(
                    $productionOrder,
                    $this->completedTotals($productionOrder) + ['updated_by' => Auth::id() ?? null]
                );
            }

            DB::commit();

            return $productionOrder;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while returning unused raw materials-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Mark a step done while the order is in progress: how many were done (a per-unit
     * step, up to the units the line covers) and when. An in-house step is only tracked; a supplier's step
     * is owed to the supplier from then (and can go on a supplier bill), and the batch is costed at
     * what it is owed
     *
     * @param int $productionOrderId
     * @param int $productionOrderCostId
     * @param array $stepData
     * @return ProductionOrder
     * @throws Throwable
     */
    public function markStepDone(int $productionOrderId, int $productionOrderCostId, array $stepData): ProductionOrder
    {
        try {
            DB::beginTransaction();

            [$productionOrder, $productionOrderCost] = $this->lockStep($productionOrderId, $productionOrderCostId);

            if ($productionOrderCost->done_date !== null) {
                throw ValidationException::withMessages([
                    'done_date' => 'This step is already marked done.',
                ]);
            }

            $doneQuantity = null;

            if ($productionOrderCost->type === ProductionOrderConstant::COST_PER_UNIT) {
                $lineQuantity = $productionOrderCost->unitsCovered((float)$productionOrder->quantity);
                $doneQuantity = round((float)($stepData['done_quantity'] ?? $lineQuantity), 3);

                if ($doneQuantity <= 0 || $doneQuantity > $lineQuantity) {
                    throw ValidationException::withMessages([
                        'done_quantity' => 'Enter how many were done, up to '
                            . $this->formatQuantity($lineQuantity) . '.',
                    ]);
                }
            }

            $this->productionOrderRepository->updateCostDone($productionOrderCost, [
                'done_quantity' => $doneQuantity,
                'done_date' => $stepData['done_date'],
                'owed_amount' => $productionOrderCost->supplier_id
                    ? $productionOrderCost->owedFor($doneQuantity)
                    : null,
            ]);

            DB::commit();

            return $productionOrder;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while marking a production step done-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Mark a step not done again (marked by mistake), while the order is in progress and
     * the step is not on a supplier bill
     *
     * @param int $productionOrderId
     * @param int $productionOrderCostId
     * @return ProductionOrder
     * @throws Throwable
     */
    public function undoStepDone(int $productionOrderId, int $productionOrderCostId): ProductionOrder
    {
        try {
            DB::beginTransaction();

            [$productionOrder, $productionOrderCost] = $this->lockStep($productionOrderId, $productionOrderCostId);

            if ($productionOrderCost->supplier_bill_id !== null) {
                throw ValidationException::withMessages([
                    'done_date' => 'This step is on a supplier bill. Cancel the bill first.',
                ]);
            }

            $this->productionOrderRepository->updateCostDone($productionOrderCost, []);

            DB::commit();

            return $productionOrder;

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while undoing a production step-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Lock the production order and find one of its steps; the order must be in progress.
     * Runs inside the caller's transaction
     *
     * @param int $productionOrderId
     * @param int $productionOrderCostId
     * @return array{0: ProductionOrder, 1: ProductionOrderCost}
     * @throws Exception
     */
    private function lockStep(int $productionOrderId, int $productionOrderCostId): array
    {
        $productionOrder = $this->productionOrderRepository->showForUpdate(
            TenantContextHelper::requireTenantId(),
            $productionOrderId
        );

        if (!in_array($productionOrder->status, ProductionOrderConstant::STEP_STATUSES, true)) {
            throw ValidationException::withMessages([
                'done_date' => $productionOrder->status === ProductionOrderConstant::STATUS_DRAFT
                    ? 'Start the production order first.'
                    : 'The steps of a ' . strtolower($productionOrder->status_label)
                    . ' production order can\'t change.',
            ]);
        }

        $productionOrderCost = $this->productionOrderRepository->showCost(
            $productionOrder->id,
            $productionOrderCostId
        );

        return [$productionOrder, $productionOrderCost];
    }

    /**
     *
     * Summary: Apply a status change and its stock movements. Starting takes the raw materials out
     * of stock at their average cost (into the workshop, or sent to the suppliers). Completing
     * (starting first if needed) receives whatever is still to come unless receiveRemaining is
     * false (a short delivery), then fixes the batch's cost: the cost of what was never received is
     * kept as its loss; steps not marked done yet are marked done for what was received.
     * Cancelling (refused while a step is on a supplier bill) takes every received product back out
     * (refused if sold) and puts the raw materials not yet returned back at the cost they left at.
     * Runs inside the caller's transaction
     *
     * @param ProductionOrder $productionOrder
     * @param int $toStatus
     * @param bool $receiveRemaining
     * @return ProductionOrder
     * @throws Throwable
     */
    private function moveToStatus(
        ProductionOrder $productionOrder,
        int             $toStatus,
        bool            $receiveRemaining = true
    ): ProductionOrder
    {
        $fromStatus = $productionOrder->status;

        if (!in_array($toStatus, ProductionOrderConstant::TRANSITIONS[$fromStatus] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => 'A ' . strtolower($productionOrder->status_label) . ' production order can\'t be marked '
                    . strtolower(ProductionOrderConstant::STATUSES[$toStatus]) . '.',
            ]);
        }

        if ($toStatus === ProductionOrderConstant::STATUS_CANCELLED) {
            $billedStep = $this->productionOrderRepository->costsFor($productionOrder->id)
                ->first(
                    fn(ProductionOrderCost $productionOrderCost) => $productionOrderCost->supplier_bill_id !== null
                );

            if ($billedStep) {
                throw ValidationException::withMessages([
                    'status' => 'A step of this order is on a supplier bill. Cancel the bill first.',
                ]);
            }
        }

        if ($toStatus === ProductionOrderConstant::STATUS_COMPLETED
            || in_array($fromStatus, ProductionOrderConstant::MATERIALS_ISSUED_STATUSES, true)) {
            $this->lockProductVariant(
                $productionOrder,
                $toStatus === ProductionOrderConstant::STATUS_CANCELLED
            );
        }

        if ($fromStatus === ProductionOrderConstant::STATUS_DRAFT &&
            $toStatus !== ProductionOrderConstant::STATUS_CANCELLED) {
            $productionOrder = $this->productionOrderRepository->update($productionOrder, [
                'status' => ProductionOrderConstant::STATUS_IN_PROGRESS,
                'material_cost' => $this->issueMaterials($productionOrder),
                'started_at' => now(),
                'updated_by' => Auth::id() ?? null,
            ]);
        }

        if ($toStatus === ProductionOrderConstant::STATUS_COMPLETED) {
            $remainingQuantity = $this->remainingQuantity($productionOrder);

            if ($receiveRemaining && $remainingQuantity > 0) {
                $productionOrder = $this->receiveProducts(
                    $productionOrder,
                    [
                        'quantity' => $remainingQuantity,
                        'received_date' => now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString(),
                    ],
                    'status'
                );
            }

            $this->finishOpenSteps($productionOrder);

            $productionOrder = $this->productionOrderRepository->update(
                $productionOrder,
                $this->completedTotals($productionOrder) + [
                    'status' => ProductionOrderConstant::STATUS_COMPLETED,
                    'completed_at' => now(),
                    'updated_by' => Auth::id() ?? null,
                ]
            );
        }

        if ($toStatus === ProductionOrderConstant::STATUS_CANCELLED) {
            if (in_array($fromStatus, ProductionOrderConstant::MATERIALS_ISSUED_STATUSES, true)) {
                $receipts = $this->productionOrderRepository->receiptsFor($productionOrder->id);

                foreach ($receipts->reverse() as $productionReceipt) {
                    $this->moveFinishedStock(
                        $productionOrder,
                        StockMovementConstant::TYPE_PRODUCTION_RETURN,
                        (float)$productionReceipt->quantity,
                        (float)$productionReceipt->unit_cost,
                        'Production cancelled: ' . $productionOrder->code
                    );
                }

                $this->returnIssuedMaterials($productionOrder);
            }

            $productionOrder = $this->productionOrderRepository->update($productionOrder, [
                'status' => ProductionOrderConstant::STATUS_CANCELLED,
                'updated_by' => Auth::id() ?? null,
            ]);
        }

        $orderNote = $this->syncLinkedOrder(
            $productionOrder,
            $fromStatus,
            $toStatus
        );

        $productionOrder->setAttribute('order_note', $orderNote);

        return $productionOrder;
    }

    /**
     *
     * Summary: Record a receipt of finished products and add them to stock. Each unit takes the
     * batch's cost not yet in stock spread over the units still to come (so returned materials and
     * earlier receipts are allowed for). Runs inside the caller's transaction, with the product variant locked
     *
     * @param ProductionOrder $productionOrder
     * @param array $productionReceiptData
     * @param string $field where a quantity error is reported
     * @return ProductionOrder
     * @throws Throwable
     */
    private function receiveProducts(
        ProductionOrder $productionOrder,
        array           $productionReceiptData,
        string          $field
    ): ProductionOrder
    {
        $quantity = round((float)$productionReceiptData['quantity'], 3);
        $remainingQuantity = $this->remainingQuantity($productionOrder);

        if ($quantity > $remainingQuantity) {
            throw ValidationException::withMessages([
                $field => 'Only ' . $this->formatQuantity($remainingQuantity) . ' more can be received on this order.',
            ]);
        }

        $remainingCost = max(
            0,
            round($this->expectedTotalCost($productionOrder) - (float)$productionOrder->received_cost, 2)
        );
        $unitCost = round($remainingCost / $remainingQuantity, 4);
        $totalCost = $quantity == $remainingQuantity ? $remainingCost : round($unitCost * $quantity, 2);

        $receivedQuantity = round((float)$productionOrder->received_quantity + $quantity, 3);

        $this->moveFinishedStock(
            $productionOrder,
            StockMovementConstant::TYPE_PRODUCTION,
            $quantity,
            $unitCost,
            'Made in production ' . $productionOrder->code
        );

        $this->handOverToLinkedOrder($productionOrder, $quantity);

        $this->productionOrderRepository->storeReceipt([
            'tenant_id' => $productionOrder->tenant_id,
            'production_order_id' => $productionOrder->id,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'total_cost' => $totalCost,
            'received_date' => $productionReceiptData['received_date'],
            'reference' => $productionReceiptData['reference'] ?? null,
            'remarks' => $productionReceiptData['remarks'] ?? null,
            'created_by' => Auth::id() ?? null,
        ]);

        return $this->productionOrderRepository->update($productionOrder, [
            'received_quantity' => $receivedQuantity,
            'received_cost' => round((float)$productionOrder->received_cost + $totalCost, 2),
            'updated_by' => Auth::id() ?? null,
        ]);
    }

    /**
     *
     * Summary: When the linked customer order already holds the variant (confirmed from stock before
     * the products were made), hand it the units just received, so the order takes this batch's cost
     * and the stock it took goes back to its own batches
     *
     * @param ProductionOrder $productionOrder
     * @param float $quantity
     * @return void
     * @throws Throwable
     */
    private function handOverToLinkedOrder(ProductionOrder $productionOrder, float $quantity): void
    {
        if (!$productionOrder->order_id) {
            return;
        }

        try {
            $order = $this->orderRepository->show(
                $productionOrder->tenant_id,
                $productionOrder->order_id
            );

        } catch (ModelNotFoundException) {
            return;
        }

        if (!in_array($order->status, OrderConstant::STOCK_HOLDING_STATUSES, true)) {
            return;
        }

        $this->stockMovementService->moveOrderToProductionBatch(
            $productionOrder->product_variant_id,
            $order->id,
            $productionOrder->id,
            $quantity,
            'Made for this order in production ' . $productionOrder->code
        );
    }

    /**
     *
     * Summary: A completed batch's final cost: the materials used (less those returned) and its
     * cost lines, each at what it costs now (a supplier's step at what the supplier is owed). Each
     * received unit cost the average of what went into stock; the cost not in stock is the loss
     *
     * @param ProductionOrder $productionOrder
     * @return array{other_cost: float, total_cost: float, unit_cost: float|null, loss_cost: float}
     * @throws Exception
     */
    private function completedTotals(ProductionOrder $productionOrder): array
    {
        $otherCost = $this->currentOtherCost($productionOrder);
        $totalCost = round(
            (float)$productionOrder->material_cost - (float)$productionOrder->returned_material_cost + $otherCost,
            2
        );
        $receivedQuantity = (float)$productionOrder->received_quantity;

        return [
            'other_cost' => $otherCost,
            'total_cost' => $totalCost,
            'unit_cost' => $receivedQuantity > 0
                ? round((float)$productionOrder->received_cost / $receivedQuantity, 4)
                : null,
            'loss_cost' => round($totalCost - (float)$productionOrder->received_cost, 2),
        ];
    }

    /**
     *
     * Summary: What the whole batch is expected to cost while in progress: the materials issued
     * (less those returned) and its cost lines at what they cost now
     *
     * @param ProductionOrder $productionOrder
     * @return float
     * @throws Exception
     */
    private function expectedTotalCost(ProductionOrder $productionOrder): float
    {
        return round(
            (float)$productionOrder->material_cost - (float)$productionOrder->returned_material_cost
            + $this->currentOtherCost($productionOrder),
            2
        );
    }

    /**
     *
     * Summary: The batch's steps (a supplier's step at what it is owed once done) and extra costs
     * added up
     *
     * @param ProductionOrder $productionOrder
     * @return float
     * @throws Exception
     */
    private function currentOtherCost(ProductionOrder $productionOrder): float
    {
        return round(
            $this->productionOrderRepository->costsFor($productionOrder->id)
                ->sum(fn(ProductionOrderCost $productionOrderCost) => $productionOrderCost->currentAmount())
            + $this->productionOrderRepository->extraCostsTotal($productionOrder->id),
            2
        );
    }

    /**
     *
     * Summary: On completion, mark the steps not marked done yet as done: a per-unit step for its
     * share of what was received (all of it for a line covering the batch), a batch step in full (a
     * supplier is owed for its steps)
     *
     * @param ProductionOrder $productionOrder
     * @return void
     * @throws Exception
     */
    private function finishOpenSteps(ProductionOrder $productionOrder): void
    {
        $openSteps = $this->productionOrderRepository->costsFor($productionOrder->id)
            ->filter(fn(ProductionOrderCost $productionOrderCost) => $productionOrderCost->done_date === null);

        foreach ($openSteps as $productionOrderCost) {
            $batch = (float)$productionOrder->quantity;
            $doneQuantity = $productionOrderCost->type === ProductionOrderConstant::COST_PER_UNIT
                ? round(
                    $productionOrderCost->unitsCovered($batch) * (float)$productionOrder->received_quantity
                    / max($batch, 0.001),
                    3
                )
                : null;

            $this->productionOrderRepository->updateCostDone($productionOrderCost, [
                'done_quantity' => $doneQuantity,
                'done_date' => now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString(),
                'owed_amount' => $productionOrderCost->supplier_id
                    ? $productionOrderCost->owedFor($doneQuantity)
                    : null,
            ]);
        }
    }

    /**
     *
     * Summary: Each supplier doing steps of the batch: its steps' cost now, what it is owed for the
     * steps done, and how much of that is on a supplier bill
     *
     * @param ProductionOrder $productionOrder
     * @return array<int, array{supplier: mixed, steps_cost: float, owed: float, billed: float}>
     * @throws Exception
     */
    public function supplierSummary(ProductionOrder $productionOrder): array
    {
        $costs = $productionOrder->relationLoaded('costs')
            ? $productionOrder->costs
            : $this->productionOrderRepository->costsFor($productionOrder->id)->load('supplier:id,code,name');

        return $costs->filter(fn(ProductionOrderCost $productionOrderCost) => $productionOrderCost->supplier_id)
            ->groupBy('supplier_id')
            ->map(fn($supplierCosts) => [
                'supplier' => $supplierCosts->first()->supplier?->only(['id', 'code', 'name']),
                'steps_cost' => round(
                    $supplierCosts->sum(fn($productionOrderCost) => $productionOrderCost->currentAmount()),
                    2
                ),
                'owed' => round(
                    $supplierCosts->whereNotNull('done_date')
                        ->sum(fn($productionOrderCost) => (float)$productionOrderCost->owed_amount),
                    2
                ),
                'billed' => round(
                    $supplierCosts->whereNotNull('supplier_bill_id')
                        ->sum(fn($productionOrderCost) => (float)$productionOrderCost->owed_amount),
                    2
                ),
            ])
            ->values()
            ->all();
    }

    /**
     *
     * Summary: How many units are still to be received
     *
     * @param ProductionOrder $productionOrder
     * @return float
     */
    private function remainingQuantity(ProductionOrder $productionOrder): float
    {
        return max(
            0,
            round((float)$productionOrder->quantity - (float)$productionOrder->received_quantity, 3)
        );
    }

    /**
     *
     * Summary: A quantity without trailing zeros, for messages
     *
     * @param float $quantity
     * @return string
     */
    private function formatQuantity(float $quantity): string
    {
        return rtrim(
            rtrim(number_format($quantity, 3, '.', ''), '0'),
            '.'
        );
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
     * @throws Throwable
     */
    private function syncLinkedOrder(ProductionOrder $productionOrder, int $fromStatus, int $toStatus): string|null
    {
        if (!$productionOrder->order_id || $toStatus === ProductionOrderConstant::STATUS_CANCELLED) {
            return null;
        }

        try {
            $order = $this->orderRepository->show(
                $productionOrder->tenant_id,
                $productionOrder->order_id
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
            $order->id,
            $productionOrder->id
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
        } elseif (!in_array(
            $order->status,
            [OrderConstant::STATUS_CONFIRMED, OrderConstant::STATUS_IN_PRODUCTION],
            true
        )) {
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
     * @throws Throwable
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
            $messages = Arr::flatten($exception->errors());

            return isset($messages[0]) ? (string)$messages[0] : null;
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
            $productionOrder->tenant_id,
            $productionOrderItems->pluck('raw_material_id')->all()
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
                $productionOrderItem,
                fn() => $this->rawMaterialMovementService->store([
                    'raw_material_id' => $productionOrderItem->raw_material_id,
                    'type' => RawMaterialMovementConstant::TYPE_PRODUCTION,
                    'quantity' => -(float)$productionOrderItem->quantity,
                    'reference_type' => ProductionOrder::class,
                    'reference_id' => $productionOrder->id,
                    'remarks' => 'Used in production ' . $productionOrder->code,
                ])
            );

            $productionOrderItem = $this->productionOrderRepository->updateItemCost(
                $productionOrderItem,
                (float)$rawMaterialMovement->unit_cost
            );

            $materialCost += (float)$productionOrderItem->total_cost;
        }

        return round($materialCost, 2);
    }

    /**
     *
     * Summary: Put the raw materials not yet returned back into stock at the cost they were issued
     * at, so their average cost goes back to what it was
     *
     * @param ProductionOrder $productionOrder
     * @return void
     * @throws Exception
     */
    private function returnIssuedMaterials(ProductionOrder $productionOrder): void
    {
        $productionOrderItems = $this->productionOrderRepository->itemsFor($productionOrder->id);

        foreach ($productionOrderItems->sortBy('raw_material_id') as $productionOrderItem) {
            $quantity = round(
                (float)$productionOrderItem->quantity - (float)$productionOrderItem->returned_quantity,
                3
            );

            if ($quantity <= 0) {
                continue;
            }

            $this->moveItemStock(
                $productionOrderItem,
                fn() => $this->rawMaterialMovementService->store([
                    'raw_material_id' => $productionOrderItem->raw_material_id,
                    'type' => RawMaterialMovementConstant::TYPE_PRODUCTION_RETURN,
                    'quantity' => $quantity,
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
     * Summary: Add finished products to stock (TYPE_PRODUCTION) or take them back out
     * (TYPE_PRODUCTION_RETURN) at the cost they were received at
     *
     * @param ProductionOrder $productionOrder
     * @param int $type
     * @param float $quantity
     * @param float $unitCost
     * @param string $remarks
     * @return void
     * @throws ValidationException|Throwable
     */
    private function moveFinishedStock(
        ProductionOrder $productionOrder,
        int             $type,
        float           $quantity,
        float           $unitCost,
        string          $remarks
    ): void
    {
        $isAdding = $type === StockMovementConstant::TYPE_PRODUCTION;

        try {
            $this->stockMovementService->store([
                'product_variant_id' => $productionOrder->product_variant_id,
                'production_order_id' => $productionOrder->id,
                'type' => $type,
                'quantity' => ($isAdding ? 1 : -1) * $quantity,
                'unit_cost' => $unitCost,
                'reference_type' => ProductionOrder::class,
                'reference_id' => $productionOrder->id,
                'remarks' => $remarks,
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
     * can't receive products, but can be cancelled out of stock (withTrashed)
     *
     * @param ProductionOrder $productionOrder
     * @param bool $withTrashed
     * @return void
     * @throws Exception
     */
    private function lockProductVariant(ProductionOrder $productionOrder, bool $withTrashed = false): void
    {
        try {
            $this->productVariantRepository->showForUpdate(
                $productionOrder->tenant_id,
                $productionOrder->product_variant_id,
                $withTrashed
            );

        } catch (ModelNotFoundException) {
            throw ValidationException::withMessages([
                'status' => 'The product on this production order has been deleted.',
            ]);
        }
    }

    /**
     *
     * Summary: A step can be split between suppliers (or a supplier and in-house), each line
     * covering part of the batch: a per-unit line (the batch unless given) or a per-batch line with
     * units given (a per-batch line without them is a setup charge, not part of the split). A line
     * covers at most the batch, and the lines of one step together no more than it (fewer is allowed:
     * part of a step may not be needed)
     *
     * @param array $productionCosts
     * @param float $quantity
     * @return void
     * @throws ValidationException
     */
    private function ensureStepQuantities(array $productionCosts, float $quantity): void
    {
        $perStep = [];

        foreach (array_values($productionCosts) as $index => $productionCostData) {
            $type = (int)$productionCostData['type'];
            $hasUnits = !empty($productionCostData['quantity']);

            if ($type !== ProductionOrderConstant::COST_PER_UNIT
                && !($type === ProductionOrderConstant::COST_EXTRA && $hasUnits)) {
                continue;
            }

            $units = round((float)($hasUnits ? $productionCostData['quantity'] : $quantity), 3);

            if ($units > $quantity) {
                throw ValidationException::withMessages([
                    'production_costs.' . $index . '.quantity' => 'A step line can cover at most the '
                        . $this->formatQuantity($quantity) . ' being made.',
                ]);
            }

            $costTypeId = (int)$productionCostData['cost_type_id'];
            $perStep[$costTypeId] = round(($perStep[$costTypeId] ?? 0) + $units, 3);

            if ($perStep[$costTypeId] > $quantity) {
                throw ValidationException::withMessages([
                    'production_costs.' . $index . '.quantity' => 'The lines of this step add up to more than the '
                        . $this->formatQuantity($quantity) . ' being made.',
                ]);
            }
        }
    }

    /**
     *
     * Summary: What the batch's steps and extra costs add up to: each per-unit step times the units
     * it covers (the batch unless split), each per-batch step and extra cost once; a salaried step
     * costs nothing
     *
     * @param array $productionCosts
     * @param array $extraCosts
     * @param float $quantity
     * @return float
     */
    private function otherCost(array $productionCosts, array $extraCosts, float $quantity): float
    {
        $total = 0;

        foreach ($productionCosts as $productionCostData) {
            $type = (int)$productionCostData['type'];
            $amount = round((float)$productionCostData['amount'], 2);

            if ($type === ProductionOrderConstant::COST_SALARY) {
                continue;
            }

            $units = round((float)($productionCostData['quantity'] ?? $quantity), 3);
            $total += $type === ProductionOrderConstant::COST_PER_UNIT ? round($amount * $units, 2) : $amount;
        }

        foreach ($extraCosts as $extraCostData) {
            $total += round((float)$extraCostData['amount'], 2);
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
            $tenantId,
            [$productVariantId]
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
            $tenantId,
            array_column($productionItems, 'raw_material_id')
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
                $tenantId,
                $orderId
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
