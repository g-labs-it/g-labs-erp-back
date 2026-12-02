<?php

namespace App\Repositories\ProductionOrder;

use App\Helpers\ApiExceptionHelper;
use App\Constants\ProductionOrderConstant;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderCost;
use App\Models\ProductionOrderExtraCost;
use App\Models\ProductionMaterialReturn;
use App\Models\ProductionOrderItem;
use App\Models\ProductionReceipt;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProductionOrderRepository
{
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
            $query = ProductionOrder::with([
                'productVariant:id,product_id,sku,name,image,deleted_at',
                'productVariant.product:id,code,name,unit,deleted_at',
                'order:id,code,customer_id,status,delivery_method,delivery_date,deleted_at',
                'order.customer:id,code,name',
                'costs:id,production_order_id,supplier_id',
                'costs.supplier:id,code,name,deleted_at',
                'createdBy:id,name',
            ])->withCount([
                'items',
            ])->orderBy('id', 'DESC');

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'tenant_id':
                            $query->where('tenant_id', '=', $filterValue);
                            break;

                        case 'status':
                            $query->whereIn('status', (array)$filterValue);
                            break;

                        case 'product_variant_id':
                            $query->where('product_variant_id', '=', $filterValue);
                            break;

                        case 'order_id':
                            $query->where('order_id', '=', $filterValue);
                            break;

                        case 'method':
                            (int)$filterValue === ProductionOrderConstant::METHOD_OUTSOURCED
                                ? $query->whereHas(
                                'costs',
                                fn($costQuery) => $costQuery->whereNotNull('supplier_id')
                            )
                                : $query->whereDoesntHave(
                                'costs',
                                fn($costQuery) => $costQuery->whereNotNull('supplier_id')
                            );
                            break;

                        case 'supplier_id':
                            $query->whereHas(
                                'costs',
                                fn($costQuery) => $costQuery->where('supplier_id', '=', $filterValue)
                            );
                            break;

                        case 'date_from':
                            $query->whereDate('planned_date', '>=', $filterValue);
                            break;

                        case 'date_to':
                            $query->whereDate('planned_date', '<=', $filterValue);
                            break;

                        case 'search':
                            $query->where(function ($q) use ($filterValue) {
                                $q->where('code', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhereHas('productVariant', function ($variantQuery) use ($filterValue) {
                                        $variantQuery->withTrashed()
                                            ->where(function ($variantWhere) use ($filterValue) {
                                                $variantWhere->where('sku', 'LIKE', '%' . $filterValue . '%')
                                                    ->orWhere('name', 'LIKE', '%' . $filterValue . '%')
                                                    ->orWhereHas('product', function ($product) use ($filterValue) {
                                                        $product->where('code', 'LIKE', '%' . $filterValue . '%')
                                                            ->orWhere('name', 'LIKE', '%' . $filterValue . '%');
                                                    });
                                            });
                                    })
                                    ->orWhereHas('order', function ($orderQuery) use ($filterValue) {
                                        $orderQuery->withTrashed()->where('code', 'LIKE', '%' . $filterValue . '%');
                                    })
                                    ->orWhereHas('costs.supplier', function ($supplierQuery) use ($filterValue) {
                                        $supplierQuery->withTrashed()
                                            ->where(function ($supplierWhere) use ($filterValue) {
                                                $supplierWhere->where('code', 'LIKE', '%' . $filterValue . '%')
                                                    ->orWhere('name', 'LIKE', '%' . $filterValue . '%');
                                            });
                                    });
                            });
                            break;
                    }
                }
            }

            if ($perPage === null) {
                return $query->get();
            }

            return $query->paginate($perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching production orders-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific production order by ID
     *
     * @param int $tenantId
     * @param int $productionOrderId
     * @return ProductionOrder
     * @throws Exception
     */
    public function show(int $tenantId, int $productionOrderId): ProductionOrder
    {
        try {
            return ProductionOrder::where('tenant_id', '=', $tenantId)->findOrFail($productionOrderId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a production order-(repository): '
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
     * @throws Exception
     */
    public function store(array $productionOrderData): ProductionOrder
    {
        try {
            $productionOrder = new ProductionOrder();
            $productionOrder->tenant_id = $productionOrderData['tenant_id'];
            $productionOrder->product_variant_id = $productionOrderData['product_variant_id'];
            $productionOrder->order_id = $productionOrderData['order_id'] ?? null;
            $productionOrder->status = $productionOrderData['status'];
            $productionOrder->quantity = $productionOrderData['quantity'];
            $productionOrder->planned_date = $productionOrderData['planned_date'] ?? null;
            $productionOrder->other_cost = $productionOrderData['other_cost'] ?? 0;
            $productionOrder->remarks = $productionOrderData['remarks'] ?? null;
            $productionOrder->created_by = $productionOrderData['created_by'];
            $productionOrder->save();

            return $productionOrder;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a production order-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the production order
     *
     * @param ProductionOrder $productionOrder
     * @param array $productionOrderData
     * @return ProductionOrder
     * @throws Exception
     */
    public function update(ProductionOrder $productionOrder, array $productionOrderData): ProductionOrder
    {
        try {
            if (isset($productionOrderData['product_variant_id'])) $productionOrder->product_variant_id =
                $productionOrderData['product_variant_id'];
            if (array_key_exists('order_id', $productionOrderData)) $productionOrder->order_id =
                $productionOrderData['order_id'];
            if (isset($productionOrderData['status'])) $productionOrder->status = $productionOrderData['status'];
            if (isset($productionOrderData['quantity'])) $productionOrder->quantity = $productionOrderData['quantity'];
            if (isset($productionOrderData['received_quantity'])) $productionOrder->received_quantity =
                $productionOrderData['received_quantity'];
            if (array_key_exists('planned_date', $productionOrderData)) $productionOrder->planned_date =
                $productionOrderData['planned_date'];
            if (isset($productionOrderData['other_cost'])) $productionOrder->other_cost =
                $productionOrderData['other_cost'];
            if (array_key_exists('material_cost', $productionOrderData)) $productionOrder->material_cost =
                $productionOrderData['material_cost'];
            if (isset($productionOrderData['returned_material_cost'])) $productionOrder->returned_material_cost =
                $productionOrderData['returned_material_cost'];
            if (array_key_exists('total_cost', $productionOrderData)) $productionOrder->total_cost =
                $productionOrderData['total_cost'];
            if (array_key_exists('unit_cost', $productionOrderData)) $productionOrder->unit_cost =
                $productionOrderData['unit_cost'];
            if (isset($productionOrderData['received_cost'])) $productionOrder->received_cost =
                $productionOrderData['received_cost'];
            if (array_key_exists('loss_cost', $productionOrderData)) $productionOrder->loss_cost =
                $productionOrderData['loss_cost'];
            if (array_key_exists('started_at', $productionOrderData)) $productionOrder->started_at =
                $productionOrderData['started_at'];
            if (array_key_exists('completed_at', $productionOrderData)) $productionOrder->completed_at =
                $productionOrderData['completed_at'];
            if (array_key_exists('remarks', $productionOrderData)) $productionOrder->remarks =
                $productionOrderData['remarks'];
            $productionOrder->updated_by = $productionOrderData['updated_by'];
            $productionOrder->save();

            return $productionOrder;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the production order-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the production order
     *
     * @param ProductionOrder $productionOrder
     * @return bool
     * @throws Exception
     */
    public function destroy(ProductionOrder $productionOrder): bool
    {
        try {
            return $productionOrder->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the production order-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific production order by ID and lock its row until the transaction ends
     *
     * @param int $tenantId
     * @param int $productionOrderId
     * @return ProductionOrder
     * @throws Exception
     */
    public function showForUpdate(int $tenantId, int $productionOrderId): ProductionOrder
    {
        try {
            return ProductionOrder::where('tenant_id', '=', $tenantId)
                ->lockForUpdate()
                ->findOrFail($productionOrderId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a production order-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the raw material lines of a production order
     *
     * @param int $productionOrderId
     * @return Collection
     * @throws Exception
     */
    public function itemsFor(int $productionOrderId): Collection
    {
        try {
            return ProductionOrderItem::where('production_order_id', '=', $productionOrderId)
                ->orderBy('position')
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching production order items-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Replace the raw material lines of a production order
     *
     * @param ProductionOrder $productionOrder
     * @param array $productionItems
     * @return void
     * @throws Exception
     */
    public function replaceItems(ProductionOrder $productionOrder, array $productionItems): void
    {
        try {
            ProductionOrderItem::where('production_order_id', '=', $productionOrder->id)->delete();

            foreach (array_values($productionItems) as $index => $productionItemData) {
                $productionOrderItem = new ProductionOrderItem();
                $productionOrderItem->production_order_id = $productionOrder->id;
                $productionOrderItem->raw_material_id = $productionItemData['raw_material_id'];
                $productionOrderItem->quantity = round((float)$productionItemData['quantity'], 3);
                $productionOrderItem->position = $index;
                $productionOrderItem->save();
            }

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while saving production order items-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Add a raw material line to a production order in progress, already issued at its cost
     *
     * @param ProductionOrder $productionOrder
     * @param array $productionItemData
     * @return ProductionOrderItem
     * @throws Exception
     */
    public function storeIssuedItem(ProductionOrder $productionOrder, array $productionItemData): ProductionOrderItem
    {
        try {
            $productionOrderItem = new ProductionOrderItem();
            $productionOrderItem->production_order_id = $productionOrder->id;
            $productionOrderItem->raw_material_id = $productionItemData['raw_material_id'];
            $productionOrderItem->quantity = $productionItemData['quantity'];
            $productionOrderItem->unit_cost = $productionItemData['unit_cost'];
            $productionOrderItem->total_cost = $productionItemData['total_cost'];
            $productionOrderItem->position = $productionItemData['position'];
            $productionOrderItem->save();

            return $productionOrderItem;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while adding a production order item-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update an issued raw material line: more issued (quantity and cost) or a new place
     *
     * @param ProductionOrderItem $productionOrderItem
     * @param array $productionItemData
     * @return ProductionOrderItem
     * @throws Exception
     */
    public function updateIssuedItem(
        ProductionOrderItem $productionOrderItem,
        array               $productionItemData
    ): ProductionOrderItem
    {
        try {
            if (isset($productionItemData['quantity'])) $productionOrderItem->quantity =
                $productionItemData['quantity'];
            if (isset($productionItemData['unit_cost'])) $productionOrderItem->unit_cost =
                $productionItemData['unit_cost'];
            if (isset($productionItemData['total_cost'])) $productionOrderItem->total_cost =
                $productionItemData['total_cost'];
            if (isset($productionItemData['position'])) $productionOrderItem->position =
                $productionItemData['position'];
            $productionOrderItem->save();

            return $productionOrderItem;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating a production order item-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Save the cost a raw material line was issued at (null when it's put back)
     *
     * @param ProductionOrderItem $productionOrderItem
     * @param float|null $unitCost
     * @return ProductionOrderItem
     * @throws Exception
     */
    public function updateItemCost(ProductionOrderItem $productionOrderItem, float|null $unitCost): ProductionOrderItem
    {
        try {
            $productionOrderItem->unit_cost = $unitCost;
            $productionOrderItem->total_cost = $unitCost === null
                ? null
                : round((float)$productionOrderItem->quantity * $unitCost, 2);
            $productionOrderItem->save();

            return $productionOrderItem;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the production order item cost-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Replace the cost lines of a production order. A per-unit line's amount is its amount
     * per unit times the units it covers (the batch unless the step is split); a per-batch line's is
     * the amount given
     *
     * @param ProductionOrder $productionOrder
     * @param array $productionCosts
     * @return void
     * @throws Exception
     */
    public function replaceCosts(ProductionOrder $productionOrder, array $productionCosts): void
    {
        try {
            ProductionOrderCost::where('production_order_id', '=', $productionOrder->id)->delete();

            foreach (array_values($productionCosts) as $index => $productionCostData) {
                $productionOrderCost = new ProductionOrderCost();
                $productionOrderCost->production_order_id = $productionOrder->id;
                $this->fillCost($productionOrderCost, $productionOrder, $productionCostData);
                $productionOrderCost->position = $index;
                $productionOrderCost->save();
            }

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while saving production order costs-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Save the cost lines of a production order in progress. A line sent back with its `id`
     * is updated, unless `locked` (marked done or on a supplier bill), which only takes its new place;
     * a line without one is added; a line not sent back is removed (the service keeps locked lines)
     *
     * @param ProductionOrder $productionOrder
     * @param array $productionCosts
     * @return void
     * @throws Exception
     */
    public function syncCosts(ProductionOrder $productionOrder, array $productionCosts): void
    {
        try {
            $existingCosts = ProductionOrderCost::where('production_order_id', '=', $productionOrder->id)
                ->get()
                ->keyBy('id');
            $keptIds = [];

            foreach (array_values($productionCosts) as $index => $productionCostData) {
                $productionOrderCost = !empty($productionCostData['id'])
                    ? $existingCosts->get((int)$productionCostData['id'])
                    : null;

                if (!$productionOrderCost) {
                    $productionOrderCost = new ProductionOrderCost();
                    $productionOrderCost->production_order_id = $productionOrder->id;
                }

                if (empty($productionCostData['locked'])) {
                    $this->fillCost($productionOrderCost, $productionOrder, $productionCostData);
                }

                $productionOrderCost->position = $index;
                $productionOrderCost->save();
                $keptIds[] = $productionOrderCost->id;
            }

            ProductionOrderCost::where('production_order_id', '=', $productionOrder->id)
                ->whereNotIn('id', $keptIds)
                ->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while saving production order costs-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Set a cost line's fields. A per-unit line's amount is its amount per unit times the units
     * it covers (the batch unless the step is split); a per-batch line's is the amount given
     *
     * @param ProductionOrderCost $productionOrderCost
     * @param ProductionOrder $productionOrder
     * @param array $productionCostData
     * @return void
     */
    private function fillCost(
        ProductionOrderCost $productionOrderCost,
        ProductionOrder     $productionOrder,
        array               $productionCostData
    ): void
    {
        $isPerUnit = (int)$productionCostData['type'] === ProductionOrderConstant::COST_PER_UNIT;
        $isPerBatch = (int)$productionCostData['type'] === ProductionOrderConstant::COST_EXTRA;
        $amount = (int)$productionCostData['type'] === ProductionOrderConstant::COST_SALARY
            ? 0.0
            : round((float)$productionCostData['amount'], 2);
        $quantity = match (true) {
            $isPerUnit => round((float)($productionCostData['quantity'] ?? $productionOrder->quantity), 3),
            $isPerBatch && !empty($productionCostData['quantity']) => round((float)$productionCostData['quantity'], 3),
            default => null,
        };

        $productionOrderCost->cost_type_id = $productionCostData['cost_type_id'];
        $productionOrderCost->supplier_id = $productionCostData['supplier_id'] ?? null;
        $productionOrderCost->type = (int)$productionCostData['type'];
        $productionOrderCost->description = $productionCostData['description'] ?? null;
        $productionOrderCost->unit_amount = $isPerUnit ? $amount : null;
        $productionOrderCost->quantity = $quantity;
        $productionOrderCost->amount = $isPerUnit ? round($amount * $quantity, 2) : $amount;
    }

    /**
     *
     * Summary: Count a customer order's other production orders that are still to be finished
     * (draft or in progress)
     *
     * @param int $orderId
     * @param int $exceptProductionOrderId
     * @return int
     * @throws Exception
     */
    public function countUnfinishedForOrder(int $orderId, int $exceptProductionOrderId): int
    {
        try {
            return ProductionOrder::where('order_id', '=', $orderId)
                ->where('id', '!=', $exceptProductionOrderId)
                ->whereIn('status', [
                    ProductionOrderConstant::STATUS_DRAFT,
                    ProductionOrderConstant::STATUS_IN_PROGRESS,
                ])
                ->count();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting production orders of an order-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a delivery of finished products (or a finished in-house batch)
     *
     * @param array $productionReceiptData
     * @return ProductionReceipt
     * @throws Exception
     */
    public function storeReceipt(array $productionReceiptData): ProductionReceipt
    {
        try {
            $productionReceipt = new ProductionReceipt();
            $productionReceipt->tenant_id = $productionReceiptData['tenant_id'];
            $productionReceipt->production_order_id = $productionReceiptData['production_order_id'];
            $productionReceipt->quantity = $productionReceiptData['quantity'];
            $productionReceipt->unit_cost = $productionReceiptData['unit_cost'];
            $productionReceipt->total_cost = $productionReceiptData['total_cost'];
            $productionReceipt->received_date = $productionReceiptData['received_date'];
            $productionReceipt->reference = $productionReceiptData['reference'] ?? null;
            $productionReceipt->remarks = $productionReceiptData['remarks'] ?? null;
            $productionReceipt->created_by = $productionReceiptData['created_by'];
            $productionReceipt->save();

            return $productionReceipt;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a production receipt-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a receipt of a production order by ID
     *
     * @param int $productionOrderId
     * @param int $productionReceiptId
     * @return ProductionReceipt
     * @throws Exception
     */
    public function showReceipt(int $productionOrderId, int $productionReceiptId): ProductionReceipt
    {
        try {
            return ProductionReceipt::where('production_order_id', '=', $productionOrderId)
                ->findOrFail($productionReceiptId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a production receipt-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve all receipts of a production order, oldest first
     *
     * @param int $productionOrderId
     * @return Collection
     * @throws Exception
     */
    public function receiptsFor(int $productionOrderId): Collection
    {
        try {
            return ProductionReceipt::where('production_order_id', '=', $productionOrderId)
                ->orderBy('id')
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching production receipts-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete a production receipt
     *
     * @param ProductionReceipt $productionReceipt
     * @return bool
     * @throws Exception
     */
    public function destroyReceipt(ProductionReceipt $productionReceipt): bool
    {
        try {
            return (bool)$productionReceipt->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the production receipt-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a return of an unused raw material
     *
     * @param array $productionMaterialReturnData
     * @return ProductionMaterialReturn
     * @throws Exception
     */
    public function storeMaterialReturn(array $productionMaterialReturnData): ProductionMaterialReturn
    {
        try {
            $productionMaterialReturn = new ProductionMaterialReturn();
            $productionMaterialReturn->tenant_id = $productionMaterialReturnData['tenant_id'];
            $productionMaterialReturn->production_order_id = $productionMaterialReturnData['production_order_id'];
            $productionMaterialReturn->production_order_item_id =
                $productionMaterialReturnData['production_order_item_id'];
            $productionMaterialReturn->raw_material_id = $productionMaterialReturnData['raw_material_id'];
            $productionMaterialReturn->quantity = $productionMaterialReturnData['quantity'];
            $productionMaterialReturn->unit_cost = $productionMaterialReturnData['unit_cost'];
            $productionMaterialReturn->total_cost = $productionMaterialReturnData['total_cost'];
            $productionMaterialReturn->returned_date = $productionMaterialReturnData['returned_date'];
            $productionMaterialReturn->remarks = $productionMaterialReturnData['remarks'] ?? null;
            $productionMaterialReturn->created_by = $productionMaterialReturnData['created_by'];
            $productionMaterialReturn->save();

            return $productionMaterialReturn;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a production material return-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Set how much of a raw material line has been returned unused
     *
     * @param ProductionOrderItem $productionOrderItem
     * @param float $returnedQuantity
     * @return ProductionOrderItem
     * @throws Exception
     */
    public function updateItemReturnedQuantity(
        ProductionOrderItem $productionOrderItem,
        float               $returnedQuantity
    ): ProductionOrderItem
    {
        try {
            $productionOrderItem->returned_quantity = round($returnedQuantity, 3);
            $productionOrderItem->save();

            return $productionOrderItem;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the production order item-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve all cost lines of a production order
     *
     * @param int $productionOrderId
     * @return Collection
     * @throws Exception
     */
    public function costsFor(int $productionOrderId): Collection
    {
        try {
            return ProductionOrderCost::where('production_order_id', '=', $productionOrderId)
                ->orderBy('position')
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching production order costs-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a cost line of a production order by ID
     *
     * @param int $productionOrderId
     * @param int $productionOrderCostId
     * @return ProductionOrderCost
     * @throws Exception
     */
    public function showCost(int $productionOrderId, int $productionOrderCostId): ProductionOrderCost
    {
        try {
            return ProductionOrderCost::where('production_order_id', '=', $productionOrderId)
                ->findOrFail($productionOrderCostId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a production order cost-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Mark a step done (how many, when, and what a supplier is owed), or
     * not done again when the values are null
     *
     * @param ProductionOrderCost $productionOrderCost
     * @param array $stepData
     * @return ProductionOrderCost
     * @throws Exception
     */
    public function updateCostDone(ProductionOrderCost $productionOrderCost, array $stepData): ProductionOrderCost
    {
        try {
            $productionOrderCost->done_quantity = $stepData['done_quantity'] ?? null;
            $productionOrderCost->done_date = $stepData['done_date'] ?? null;
            $productionOrderCost->owed_amount = $stepData['owed_amount'] ?? null;
            $productionOrderCost->save();

            return $productionOrderCost;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the production order cost-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Replace a production order's extra costs (one-off costs besides its steps)
     *
     * @param ProductionOrder $productionOrder
     * @param array $extraCosts
     * @return void
     * @throws Exception
     */
    public function replaceExtraCosts(ProductionOrder $productionOrder, array $extraCosts): void
    {
        try {
            ProductionOrderExtraCost::where('production_order_id', '=', $productionOrder->id)->delete();

            foreach (array_values($extraCosts) as $index => $extraCostData) {
                $extraCost = new ProductionOrderExtraCost();
                $extraCost->production_order_id = $productionOrder->id;
                $extraCost->description = trim($extraCostData['description']);
                $extraCost->amount = round((float)$extraCostData['amount'], 2);
                $extraCost->position = $index;
                $extraCost->save();
            }

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while saving production order extra costs-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: What a production order's extra costs add up to
     *
     * @param int $productionOrderId
     * @return float
     * @throws Exception
     */
    public function extraCostsTotal(int $productionOrderId): float
    {
        try {
            return round(
                (float)ProductionOrderExtraCost::where('production_order_id', '=', $productionOrderId)->sum('amount'),
                2
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while totalling production order extra costs-(repository): '
            );

            throw $exception;
        }
    }
}
