<?php

namespace App\Repositories\RawMaterialCategory;

use App\Helpers\ApiExceptionHelper;
use App\Models\RawMaterial;
use App\Models\RawMaterialCategory;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class RawMaterialCategoryRepository
{
    /**
     *
     * Summary: Retrieve all raw material categories with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = RawMaterialCategory::withCount('rawMaterials')->orderBy('name');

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
                message: 'An error occurred while fetching raw material categories-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific raw material category by ID
     *
     * @param int $tenantId
     * @param int $rawMaterialCategoryId
     * @return RawMaterialCategory
     * @throws Exception
     */
    public function show(int $tenantId, int $rawMaterialCategoryId): RawMaterialCategory
    {
        try {
            return RawMaterialCategory::where('tenant_id', '=', $tenantId)->findOrFail($rawMaterialCategoryId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a raw material category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new raw material category
     *
     * @param array $rawMaterialCategoryData
     * @return RawMaterialCategory
     * @throws Exception
     */
    public function store(array $rawMaterialCategoryData): RawMaterialCategory
    {
        try {
            $rawMaterialCategory = new RawMaterialCategory();
            $rawMaterialCategory->tenant_id = $rawMaterialCategoryData['tenant_id'];
            $rawMaterialCategory->name = $rawMaterialCategoryData['name'];
            $rawMaterialCategory->is_active = $rawMaterialCategoryData['is_active'];
            $rawMaterialCategory->created_by = $rawMaterialCategoryData['created_by'];
            $rawMaterialCategory->save();

            return $rawMaterialCategory;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a raw material category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the raw material category
     *
     * @param RawMaterialCategory $rawMaterialCategory
     * @param array $rawMaterialCategoryData
     * @return RawMaterialCategory
     * @throws Exception
     */
    public function update(
        RawMaterialCategory $rawMaterialCategory,
        array               $rawMaterialCategoryData
    ): RawMaterialCategory
    {
        try {
            if (isset($rawMaterialCategoryData['name'])) $rawMaterialCategory->name = $rawMaterialCategoryData['name'];
            if (isset($rawMaterialCategoryData['is_active'])) $rawMaterialCategory->is_active =
                $rawMaterialCategoryData['is_active'];
            $rawMaterialCategory->updated_by = $rawMaterialCategoryData['updated_by'];
            $rawMaterialCategory->save();

            return $rawMaterialCategory;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the raw material category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the raw material category
     *
     * @param RawMaterialCategory $rawMaterialCategory
     * @return bool
     * @throws Exception
     */
    public function destroy(RawMaterialCategory $rawMaterialCategory): bool
    {
        try {
            return (bool)$rawMaterialCategory->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the raw material category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a raw material category of a tenant by ID, deleted ones included
     *
     * @param int $tenantId
     * @param int $rawMaterialCategoryId
     * @return Collection|Model
     * @throws Exception
     */
    public function findWithTrashed(int $tenantId, int $rawMaterialCategoryId): Collection|Model
    {
        try {
            return RawMaterialCategory::withTrashed()
                ->where('tenant_id', '=', $tenantId)
                ->find($rawMaterialCategoryId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a raw material category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Count the non deleted raw materials in a raw material category
     *
     * @param int $rawMaterialCategoryId
     * @return int
     * @throws Exception
     */
    public function countRawMaterialsUsing(int $rawMaterialCategoryId): int
    {
        try {
            return RawMaterial::where('raw_material_category_id', '=', $rawMaterialCategoryId)->count();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting raw materials using a raw material category-(repository): '
            );

            throw $exception;
        }
    }
}
