<?php

namespace App\Repositories\RawMaterialMovement;

use App\Helpers\ApiExceptionHelper;
use App\Models\RawMaterialMovement;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class RawMaterialMovementRepository
{
    /**
     *
     * Summary: Retrieve all raw material movements with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = RawMaterialMovement::with([
                'rawMaterial:id,code,name,unit',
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

                        case 'raw_material_id':
                            $query->where('raw_material_id', '=', $filterValue);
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
                message: 'An error occurred while fetching raw material movements-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new raw material movement
     *
     * @param array $rawMaterialMovementData
     * @return RawMaterialMovement
     * @throws Exception
     */
    public function store(array $rawMaterialMovementData): RawMaterialMovement
    {
        try {
            $rawMaterialMovement = new RawMaterialMovement();
            $rawMaterialMovement->tenant_id = $rawMaterialMovementData['tenant_id'];
            $rawMaterialMovement->raw_material_id = $rawMaterialMovementData['raw_material_id'];
            $rawMaterialMovement->type = $rawMaterialMovementData['type'];
            $rawMaterialMovement->quantity = $rawMaterialMovementData['quantity'];
            $rawMaterialMovement->balance_after = $rawMaterialMovementData['balance_after'];
            $rawMaterialMovement->unit_cost = $rawMaterialMovementData['unit_cost'] ?? null;
            $rawMaterialMovement->reference_type = $rawMaterialMovementData['reference_type'] ?? null;
            $rawMaterialMovement->reference_id = $rawMaterialMovementData['reference_id'] ?? null;
            $rawMaterialMovement->remarks = $rawMaterialMovementData['remarks'] ?? null;
            $rawMaterialMovement->created_by = $rawMaterialMovementData['created_by'];
            $rawMaterialMovement->save();

            return $rawMaterialMovement;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a raw material movement-(repository): '
            );

            throw $exception;
        }
    }
}
