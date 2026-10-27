<?php

namespace App\Services\ProductCategory;

use App\Constants\ProductCategoryConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\ProductCategory;
use App\Repositories\ProductCategory\ProductCategoryRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

class ProductCategoryService
{
    protected ProductCategoryRepository $productCategoryRepository;

    /**
     * @param ProductCategoryRepository $productCategoryRepository
     */
    public function __construct(ProductCategoryRepository $productCategoryRepository)
    {
        $this->productCategoryRepository = $productCategoryRepository;
    }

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
            $search = $search ?? [];
            $search['tenant_id'] = TenantContextHelper::requireTenantId();

            return $this->productCategoryRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching product categories-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific product category by ID
     *
     * @param int $productCategoryId
     * @return ProductCategory
     * @throws Exception
     */
    public function show(int $productCategoryId): ProductCategory
    {
        try {
            return $this->productCategoryRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                productCategoryId: $productCategoryId
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product category-(service): '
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
            $productCategoryData['tenant_id'] = TenantContextHelper::requireTenantId();
            $productCategoryData['is_active'] = $productCategoryData['is_active'] ?? ProductCategoryConstant::ACTIVE;
            $productCategoryData['created_by'] = Auth::id() ?? null;

            return $this->productCategoryRepository->store($productCategoryData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a product category-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the product category
     *
     * @param int $productCategoryId
     * @param array $productCategoryData
     * @return ProductCategory
     * @throws Exception
     */
    public function update(int $productCategoryId, array $productCategoryData): ProductCategory
    {
        try {
            $productCategory = $this->productCategoryRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                productCategoryId: $productCategoryId
            );

            $productCategoryData['updated_by'] = Auth::id() ?? null;

            return $this->productCategoryRepository->update($productCategory, $productCategoryData);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the product category-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the product category
     *
     * @param int $productCategoryId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $productCategoryId): bool
    {
        try {
            $productCategory = $this->productCategoryRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                productCategoryId: $productCategoryId
            );

            return $this->productCategoryRepository->destroy($productCategory);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the product category-(service): '
            );

            throw $exception;
        }
    }
}
