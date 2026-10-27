<?php

namespace App\Repositories\ProductCategory;

use App\Helpers\ApiExceptionHelper;
use App\Models\ProductCategory;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProductCategoryRepository
{
    /**
     *
     * Summary: Retrieve all product categories with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = ProductCategory::withCount('products')->orderBy('name');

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
                message: 'An error occurred while fetching product categories-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific product category by ID
     *
     * @param int $tenantId
     * @param int $productCategoryId
     * @return ProductCategory
     * @throws Exception
     */
    public function show(int $tenantId, int $productCategoryId): ProductCategory
    {
        try {
            return ProductCategory::where('tenant_id', '=', $tenantId)->findOrFail($productCategoryId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new product category
     *
     * @param array $productCategoryData
     * @return ProductCategory
     * @throws Exception
     */
    public function store(array $productCategoryData): ProductCategory
    {
        try {
            $productCategory = new ProductCategory();
            $productCategory->tenant_id = $productCategoryData['tenant_id'];
            $productCategory->name = $productCategoryData['name'];
            $productCategory->description = $productCategoryData['description'] ?? null;
            $productCategory->is_active = $productCategoryData['is_active'];
            $productCategory->created_by = $productCategoryData['created_by'];
            $productCategory->save();

            return $productCategory;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a product category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the product category
     *
     * @param ProductCategory $productCategory
     * @param array $productCategoryData
     * @return ProductCategory
     * @throws Exception
     */
    public function update(ProductCategory $productCategory, array $productCategoryData): ProductCategory
    {
        try {
            if (isset($productCategoryData['name'])) $productCategory->name = $productCategoryData['name'];
            if (array_key_exists('description', $productCategoryData)) $productCategory->description =
                $productCategoryData['description'];
            if (isset($productCategoryData['is_active'])) $productCategory->is_active =
                $productCategoryData['is_active'];
            $productCategory->updated_by = $productCategoryData['updated_by'];
            $productCategory->save();

            return $productCategory;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the product category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the product category
     *
     * @param ProductCategory $productCategory
     * @return bool
     * @throws Exception
     */
    public function destroy(ProductCategory $productCategory): bool
    {
        try {
            return (bool)$productCategory->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the product category-(repository): '
            );

            throw $exception;
        }
    }
}
