<?php

namespace App\Repositories\ProductBatch;

use App\Constants\ProductBatchConstant;
use App\Constants\StockMovementConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\ProductBatch;
use App\Models\StockMovement;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

class ProductBatchRepository
{
    /**
     *
     * Summary: Retrieve all product batches with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = ProductBatch::with([
                'productionOrder:id,code,status,order_id',
                'purchaseItem:id,purchase_id',
                'purchaseItem.purchase:id,code',
                'mergedInto:id,code',
                'createdBy:id,name',
            ])->orderBy('received_at')->orderBy('id');

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'tenant_id':
                            $query->where('tenant_id', '=', $filterValue);
                            break;

                        case 'product_variant_id':
                            $query->where('product_variant_id', '=', $filterValue);
                            break;

                        case 'status':
                            match ($filterValue) {
                                ProductBatchConstant::STATUS_OPEN => $query->whereNull('merged_into_id')
                                    ->where('quantity_left', '>', 0),
                                ProductBatchConstant::STATUS_EMPTY => $query->whereNull('merged_into_id')
                                    ->where('quantity_left', '<=', 0),
                                ProductBatchConstant::STATUS_MERGED => $query->whereNotNull('merged_into_id'),
                                default => null,
                            };
                            break;

                        case 'search':
                            $query->where('code', 'LIKE', '%' . $filterValue . '%');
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
                message: 'An error occurred while fetching product batches-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific product batch by ID
     *
     * @param int $tenantId
     * @param int $productBatchId
     * @return ProductBatch
     * @throws Exception
     */
    public function show(int $tenantId, int $productBatchId): ProductBatch
    {
        try {
            return ProductBatch::with([
                'productVariant:id,product_id,sku,name',
                'productVariant.product:id,code,name,unit',
                'productionOrder:id,code,status,order_id',
                'purchaseItem:id,purchase_id',
                'purchaseItem.purchase:id,code',
                'mergedInto:id,code',
                'mergedBatches:id,code,merged_into_id,origin,unit_cost,production_order_id,purchase_item_id',
                'createdBy:id,name',
            ])->where('tenant_id', '=', $tenantId)->findOrFail($productBatchId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product batch-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new product batch
     *
     * @param array $productBatchData
     * @return ProductBatch
     * @throws Exception
     */
    public function store(array $productBatchData): ProductBatch
    {
        try {
            $productBatch = new ProductBatch();
            $productBatch->tenant_id = $productBatchData['tenant_id'];
            $productBatch->product_variant_id = $productBatchData['product_variant_id'];
            $productBatch->origin = $productBatchData['origin'];
            $productBatch->production_order_id = $productBatchData['production_order_id'] ?? null;
            $productBatch->purchase_item_id = $productBatchData['purchase_item_id'] ?? null;
            $productBatch->quantity = $productBatchData['quantity'];
            $productBatch->quantity_left = $productBatchData['quantity_left'];
            $productBatch->unit_cost = $productBatchData['unit_cost'];
            $productBatch->received_at = $productBatchData['received_at'];
            $productBatch->remarks = $productBatchData['remarks'] ?? null;
            $productBatch->created_by = $productBatchData['created_by'];
            $productBatch->save();

            return $productBatch;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a product batch-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the product batch's quantities, cost or merge
     *
     * @param ProductBatch $productBatch
     * @param array $productBatchData
     * @return ProductBatch
     * @throws Exception
     */
    public function update(ProductBatch $productBatch, array $productBatchData): ProductBatch
    {
        try {
            if (isset($productBatchData['quantity'])) $productBatch->quantity = $productBatchData['quantity'];
            if (isset($productBatchData['quantity_left'])) $productBatch->quantity_left =
                $productBatchData['quantity_left'];
            if (isset($productBatchData['unit_cost'])) $productBatch->unit_cost = $productBatchData['unit_cost'];
            if (isset($productBatchData['merged_into_id'])) $productBatch->merged_into_id =
                $productBatchData['merged_into_id'];
            if (isset($productBatchData['merged_at'])) $productBatch->merged_at = $productBatchData['merged_at'];
            $productBatch->save();

            return $productBatch;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the product batch-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a batch of a variant by ID and lock it for update
     *
     * @param int $tenantId
     * @param int $productVariantId
     * @param int $productBatchId
     * @return ProductBatch
     * @throws Exception
     */
    public function showForUpdate(int $tenantId, int $productVariantId, int $productBatchId): ProductBatch
    {
        try {
            return ProductBatch::where('tenant_id', '=', $tenantId)
                ->where('product_variant_id', '=', $productVariantId)
                ->lockForUpdate()
                ->findOrFail($productBatchId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product batch-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve several batches of a tenant by ID, locked for update, with their production order
     *
     * @param int $tenantId
     * @param array $productBatchIds
     * @return Collection
     * @throws Exception
     */
    public function manyForUpdate(int $tenantId, array $productBatchIds): Collection
    {
        try {
            return ProductBatch::with([
                'productionOrder:id,code,status',
            ])
                ->where('tenant_id', '=', $tenantId)
                ->whereIn('id', $productBatchIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching product batches-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the batch a production order or purchase line put a variant's stock in, locked for update
     *
     * @param int $productVariantId
     * @param string $sourceColumn production_order_id or purchase_item_id
     * @param int $sourceId
     * @return ProductBatch|null
     * @throws Exception
     */
    public function findBySourceForUpdate(int $productVariantId, string $sourceColumn, int $sourceId): ProductBatch|null
    {
        try {
            return ProductBatch::where('product_variant_id', '=', $productVariantId)
                ->where($sourceColumn, '=', $sourceId)
                ->lockForUpdate()
                ->first();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product batch-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The variant's batches that hold stock, locked for update, in the order stock leaves them:
     * the batches made by the given customer order's production orders first, then oldest first
     *
     * @param int $productVariantId
     * @param int|null $orderId
     * @return Collection
     * @throws Exception
     */
    public function openForUpdate(int $productVariantId, int|null $orderId = null): Collection
    {
        try {
            $query = ProductBatch::where('product_variant_id', '=', $productVariantId)
                ->whereNull('merged_into_id')
                ->where('quantity_left', '>', 0);

            if ($orderId !== null) {
                $query->orderByRaw(
                    'CASE WHEN production_order_id IN (SELECT id FROM production_orders WHERE order_id = ?) '
                    . 'THEN 0 ELSE 1 END',
                    [$orderId]
                );
            }

            return $query->orderBy('received_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching product batches-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Give the movements that take their batch's cost (sales, sale returns, adjustments) the
     * batch's new cost
     *
     * @param int $productBatchId
     * @param float $unitCost
     * @return int
     * @throws Exception
     */
    public function recostMovements(int $productBatchId, float $unitCost): int
    {
        try {
            return StockMovement::where('product_batch_id', '=', $productBatchId)
                ->whereIn('type', ProductBatchConstant::BATCH_COSTED_TYPES)
                ->update(['unit_cost' => $unitCost]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while re-costing a product batch\'s movements-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The value and quantity of a variant's stock that has a cost, across its batches
     *
     * @param int $productVariantId
     * @return array{value: float, quantity: float}
     * @throws Exception
     */
    public function costedStock(int $productVariantId): array
    {
        try {
            $row = ProductBatch::where('product_variant_id', '=', $productVariantId)
                ->whereNull('merged_into_id')
                ->where('quantity_left', '>', 0)
                ->where('unit_cost', '>', 0)
                ->selectRaw('COALESCE(SUM(quantity_left * unit_cost), 0) AS value, '
                    . 'COALESCE(SUM(quantity_left), 0) AS quantity')
                ->first();

            return [
                'value' => (float)$row->value,
                'quantity' => (float)$row->quantity,
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while valuing a variant\'s batches-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: What a document (an order) still holds of a variant, per batch it took it from: the units
     * taken less those put back and the cost they left at, latest taken first. Stock taken before
     * batches existed comes back under a null batch
     *
     * @param int $productVariantId
     * @param string $referenceType
     * @param int $referenceId
     * @return SupportCollection
     * @throws Exception
     */
    public function takenByReference(int $productVariantId, string $referenceType, int $referenceId): SupportCollection
    {
        try {
            return DB::table('stock_movements')
                ->where('product_variant_id', '=', $productVariantId)
                ->where('reference_type', '=', $referenceType)
                ->where('reference_id', '=', $referenceId)
                ->whereIn('type', [StockMovementConstant::TYPE_SALE, StockMovementConstant::TYPE_SALE_RETURN])
                ->groupBy('product_batch_id')
                ->selectRaw('product_batch_id, SUM(-quantity) AS quantity, '
                    . 'SUM(-quantity * COALESCE(unit_cost, 0)) AS cost, MAX(id) AS last_movement_id')
                ->orderByDesc('last_movement_id')
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching the batches a document took-(repository): '
            );

            throw $exception;
        }
    }
}
