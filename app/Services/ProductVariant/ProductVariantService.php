<?php

namespace App\Services\ProductVariant;

use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\ProductVariant;
use App\Repositories\ProductVariant\ProductVariantRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProductVariantService
{
    protected ProductVariantRepository $productVariantRepository;

    /**
     * @param ProductVariantRepository $productVariantRepository
     */
    public function __construct(ProductVariantRepository $productVariantRepository)
    {
        $this->productVariantRepository = $productVariantRepository;
    }

    /**
     *
     * Summary: Retrieve all product variants with pagination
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

            return $this->productVariantRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching product variants-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific product variant by ID
     *
     * @param int $productVariantId
     * @return ProductVariant
     * @throws Exception
     */
    public function show(int $productVariantId): ProductVariant
    {
        try {
            $productVariant = $this->productVariantRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                productVariantId: $productVariantId
            );

            $productVariant->load(
                'product:id,code,name,is_purchasable,is_manufacturable,unit',
                'optionValues.option:id,name'
            );

            return $productVariant;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product variant-(service): '
            );

            throw $exception;
        }
    }
}
