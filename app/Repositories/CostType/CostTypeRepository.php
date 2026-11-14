<?php

namespace App\Repositories\CostType;

use App\Helpers\ApiExceptionHelper;
use App\Models\CostType;
use App\Models\RecipeCost;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class CostTypeRepository
{
    /**
     *
     * Summary: Retrieve all cost types with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = CostType::orderBy('name');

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

                        case 'search':
                            $query->where('name', 'LIKE', '%' . $filterValue . '%');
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
                message: 'An error occurred while fetching cost types-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific cost type by ID
     *
     * @param int $tenantId
     * @param int $costTypeId
     * @return CostType
     * @throws Exception
     */
    public function show(int $tenantId, int $costTypeId): CostType
    {
        try {
            return CostType::where('tenant_id', '=', $tenantId)->findOrFail($costTypeId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a cost type-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new cost type
     *
     * @param array $costTypeData
     * @return CostType
     * @throws Exception
     */
    public function store(array $costTypeData): CostType
    {
        try {
            $costType = new CostType();
            $costType->tenant_id = $costTypeData['tenant_id'];
            $costType->name = $costTypeData['name'];
            $costType->is_active = $costTypeData['is_active'];
            $costType->created_by = $costTypeData['created_by'];
            $costType->save();

            return $costType;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a cost type-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the cost type
     *
     * @param CostType $costType
     * @param array $costTypeData
     * @return CostType
     * @throws Exception
     */
    public function update(CostType $costType, array $costTypeData): CostType
    {
        try {
            $costType->name = $costTypeData['name'];
            $costType->is_active = $costTypeData['is_active'];
            $costType->updated_by = $costTypeData['updated_by'];
            $costType->save();

            return $costType;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the cost type-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the cost type
     *
     * @param CostType $costType
     * @return bool
     * @throws Exception
     */
    public function destroy(CostType $costType): bool
    {
        try {
            return (bool)$costType->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the cost type-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve several cost types of a tenant by ID, deleted ones included
     *
     * @param int $tenantId
     * @param array $costTypeIds
     * @return Collection
     * @throws Exception
     */
    public function findMany(int $tenantId, array $costTypeIds): Collection
    {
        try {
            return CostType::withTrashed()
                ->where('tenant_id', '=', $tenantId)
                ->whereIn('id', $costTypeIds)
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching cost types-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Count the non deleted recipes that use a cost type
     *
     * @param int $costTypeId
     * @return int
     * @throws Exception
     */
    public function countRecipesUsing(int $costTypeId): int
    {
        try {
            return RecipeCost::where('cost_type_id', '=', $costTypeId)
                ->whereHas('recipe')
                ->distinct()
                ->count('recipe_id');

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting recipes using a cost type-(repository): '
            );

            throw $exception;
        }
    }
}
