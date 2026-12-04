<?php

namespace App\Repositories\StockMovement;

use App\Helpers\ApiExceptionHelper;
use App\Models\StockMovement;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class StockMovementRepository
{
    /**
     *
     * Summary: Retrieve all stock movements with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = StockMovement::with([
                'productVariant:id,product_id,sku,name',
                'productVariant.product:id,code,name,unit',
                'productBatch:id,code',
                'createdBy:id,name',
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

                        case 'product_variant_id':
                            $query->where('product_variant_id', '=', $filterValue);
                            break;

                        case 'product_batch_id':
                            $query->where('product_batch_id', '=', $filterValue);
                            break;

                        case 'type':
                            $query->where('type', '=', $filterValue);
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
                message: 'An error occurred while fetching stock movements-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new stock movement
     *
     * @param array $stockMovementData
     * @return StockMovement
     * @throws Exception
     */
    public function store(array $stockMovementData): StockMovement
    {
        try {
            $stockMovement = new StockMovement();
            $stockMovement->tenant_id = $stockMovementData['tenant_id'];
            $stockMovement->product_variant_id = $stockMovementData['product_variant_id'];
            $stockMovement->product_batch_id = $stockMovementData['product_batch_id'] ?? null;
            $stockMovement->type = $stockMovementData['type'];
            $stockMovement->quantity = $stockMovementData['quantity'];
            $stockMovement->balance_after = $stockMovementData['balance_after'];
            $stockMovement->unit_cost = $stockMovementData['unit_cost'] ?? null;
            $stockMovement->reference_type = $stockMovementData['reference_type'] ?? null;
            $stockMovement->reference_id = $stockMovementData['reference_id'] ?? null;
            $stockMovement->remarks = $stockMovementData['remarks'] ?? null;
            $stockMovement->created_by = $stockMovementData['created_by'];
            $stockMovement->save();

            return $stockMovement;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a stock movement-(repository): '
            );

            throw $exception;
        }
    }
}
