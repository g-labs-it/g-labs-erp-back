<?php

namespace App\Repositories\ProductionOrder;

use App\Helpers\ApiExceptionHelper;
use App\Constants\ProductionOrderConstant;
use App\Models\ProductionOrder;
use App\Models\ProductionOrderCost;
use App\Models\ProductionOrderItem;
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
                'order:id,code,customer_id,status,deleted_at',
                'order.customer:id,code,name',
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
                                                    ->orWhereHas('product', function ($productQuery) use ($filterValue) {
                                                        $productQuery->where('code', 'LIKE', '%' . $filterValue . '%')
                                                            ->orWhere('name', 'LIKE', '%' . $filterValue . '%');
                                                    });
                                            });
                                    })
                                    ->orWhereHas('order', function ($orderQuery) use ($filterValue) {
                                        $orderQuery->withTrashed()->where('code', 'LIKE', '%' . $filterValue . '%');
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
            if (array_key_exists('planned_date', $productionOrderData)) $productionOrder->planned_date =
                $productionOrderData['planned_date'];
            if (isset($productionOrderData['other_cost'])) $productionOrder->other_cost =
                $productionOrderData['other_cost'];
            if (array_key_exists('material_cost', $productionOrderData)) $productionOrder->material_cost =
                $productionOrderData['material_cost'];
            if (array_key_exists('total_cost', $productionOrderData)) $productionOrder->total_cost =
                $productionOrderData['total_cost'];
            if (array_key_exists('unit_cost', $productionOrderData)) $productionOrder->unit_cost =
                $productionOrderData['unit_cost'];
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
     * Summary: Replace the cost lines and extra costs of a production order. A cost line's amount
     * is its amount per unit times the quantity; an extra cost's is the amount given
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
                $isPerUnit = (int)$productionCostData['type'] === ProductionOrderConstant::COST_PER_UNIT;
                $amount = round((float)$productionCostData['amount'], 2);

                $productionOrderCost = new ProductionOrderCost();
                $productionOrderCost->production_order_id = $productionOrder->id;
                $productionOrderCost->cost_type_id = $productionCostData['cost_type_id'];
                $productionOrderCost->type = (int)$productionCostData['type'];
                $productionOrderCost->description = $productionCostData['description'] ?? null;
                $productionOrderCost->unit_amount = $isPerUnit ? $amount : null;
                $productionOrderCost->amount = $isPerUnit
                    ? round($amount * (float)$productionOrder->quantity, 2)
                    : $amount;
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
}
