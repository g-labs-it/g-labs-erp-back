<?php

namespace App\Repositories\RawMaterial;

use App\Helpers\ApiExceptionHelper;
use App\Models\RawMaterial;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class RawMaterialRepository
{
    /**
     *
     * Summary: Retrieve all raw materials with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = RawMaterial::with([
                'rawMaterialCategory:id,name,is_active,deleted_at',
                'createdBy:id,name',
            ])->orderBy('name');

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'tenant_id':
                            $query->where('tenant_id', '=', $filterValue);
                            break;

                        case 'is_active':
                            $query->where('is_active', '=', $filterValue);
                            break;

                        case 'raw_material_category_id':
                            $query->where('raw_material_category_id', '=', $filterValue);
                            break;

                        case 'low_stock':
                            if (filter_var($filterValue, FILTER_VALIDATE_BOOLEAN)) {
                                $query->whereNotNull('reorder_level')
                                    ->whereColumn('stock_quantity', '<=', 'reorder_level');
                            }
                            break;

                        case 'search':
                            $query->where(function ($q) use ($filterValue) {
                                $q->where('code', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhere('name', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhereHas('rawMaterialCategory', function ($categoryQuery) use ($filterValue) {
                                        $categoryQuery->where('name', 'LIKE', '%' . $filterValue . '%');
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
                message: 'An error occurred while fetching raw materials-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific raw material by ID
     *
     * @param int $tenantId
     * @param int $rawMaterialId
     * @return RawMaterial
     * @throws Exception
     */
    public function show(int $tenantId, int $rawMaterialId): RawMaterial
    {
        try {
            return RawMaterial::with([
                'rawMaterialCategory:id,name,is_active,deleted_at',
                'createdBy:id,name',
                'updatedBy:id,name',
            ])->where('tenant_id', '=', $tenantId)->findOrFail($rawMaterialId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a raw material-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new raw material
     *
     * @param array $rawMaterialData
     * @return RawMaterial
     * @throws Exception
     */
    public function store(array $rawMaterialData): RawMaterial
    {
        try {
            $rawMaterial = new RawMaterial();
            $rawMaterial->tenant_id = $rawMaterialData['tenant_id'];
            $rawMaterial->name = $rawMaterialData['name'];
            $rawMaterial->raw_material_category_id = $rawMaterialData['raw_material_category_id'] ?? null;
            $rawMaterial->unit = $rawMaterialData['unit'];
            $rawMaterial->stock_quantity = 0;
            $rawMaterial->reorder_level = $rawMaterialData['reorder_level'] ?? null;
            $rawMaterial->remarks = $rawMaterialData['remarks'] ?? null;
            $rawMaterial->is_active = $rawMaterialData['is_active'];
            $rawMaterial->created_by = $rawMaterialData['created_by'];
            $rawMaterial->save();

            return $rawMaterial;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a raw material-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the raw material
     *
     * @param RawMaterial $rawMaterial
     * @param array $rawMaterialData
     * @return RawMaterial
     * @throws Exception
     */
    public function update(RawMaterial $rawMaterial, array $rawMaterialData): RawMaterial
    {
        try {
            if (isset($rawMaterialData['name'])) $rawMaterial->name = $rawMaterialData['name'];
            if (array_key_exists('raw_material_category_id', $rawMaterialData)) $rawMaterial->raw_material_category_id =
                $rawMaterialData['raw_material_category_id'];
            if (isset($rawMaterialData['unit'])) $rawMaterial->unit = $rawMaterialData['unit'];
            if (array_key_exists('reorder_level', $rawMaterialData)) $rawMaterial->reorder_level =
                $rawMaterialData['reorder_level'];
            if (array_key_exists('remarks', $rawMaterialData)) $rawMaterial->remarks = $rawMaterialData['remarks'];
            if (isset($rawMaterialData['is_active'])) $rawMaterial->is_active = $rawMaterialData['is_active'];
            $rawMaterial->updated_by = $rawMaterialData['updated_by'];
            $rawMaterial->save();

            return $rawMaterial;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the raw material-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the raw material
     *
     * @param RawMaterial $rawMaterial
     * @return bool
     * @throws Exception
     */
    public function destroy(RawMaterial $rawMaterial): bool
    {
        try {
            return (bool)$rawMaterial->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the raw material-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a raw material and lock its row until the transaction ends, so concurrent
     * stock changes queue up. A deleted one is only found when asked for (purchase returns)
     *
     * @param int $tenantId
     * @param int $rawMaterialId
     * @param bool $withTrashed
     * @return RawMaterial
     * @throws Exception
     */
    public function showForUpdate(int $tenantId, int $rawMaterialId, bool $withTrashed = false): RawMaterial
    {
        try {
            $query = $withTrashed ? RawMaterial::withTrashed() : RawMaterial::query();

            return $query->where('tenant_id', '=', $tenantId)
                ->lockForUpdate()
                ->findOrFail($rawMaterialId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a raw material-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Set the raw material's stock quantity and average cost
     *
     * @param RawMaterial $rawMaterial
     * @param float $stockQuantity
     * @param float $averageCost
     * @return RawMaterial
     * @throws Exception
     */
    public function updateStock(RawMaterial $rawMaterial, float $stockQuantity, float $averageCost): RawMaterial
    {
        try {
            $rawMaterial->stock_quantity = $stockQuantity;
            $rawMaterial->average_cost = $averageCost;
            $rawMaterial->save();

            return $rawMaterial;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the raw material stock-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve several raw materials of a tenant by ID, deleted ones included
     *
     * @param int $tenantId
     * @param array $rawMaterialIds
     * @return Collection
     * @throws Exception
     */
    public function findMany(int $tenantId, array $rawMaterialIds): Collection
    {
        try {
            return RawMaterial::withTrashed()
                ->where('tenant_id', '=', $tenantId)
                ->whereIn('id', $rawMaterialIds)
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching raw materials-(repository): '
            );

            throw $exception;
        }
    }
}
