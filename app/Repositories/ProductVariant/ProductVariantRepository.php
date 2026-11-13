<?php

namespace App\Repositories\ProductVariant;

use App\Helpers\ApiExceptionHelper;
use App\Models\ProductVariant;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProductVariantRepository
{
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
            $query = ProductVariant::with([
                'product:id,code,name,is_purchasable,is_manufacturable,unit',
            ])->whereHas('product')->orderBy('product_id', 'DESC')->orderBy('position');

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'tenant_id':
                            $query->where('tenant_id', '=', $filterValue);
                            break;

                        case 'product_id':
                            $query->where('product_id', '=', $filterValue);
                            break;

                        case 'is_active':
                            $query->where('is_active', '=', $filterValue);
                            break;

                        case 'is_purchasable':
                            $query->whereHas('product', fn($q) => $q->where('is_purchasable', '=', $filterValue));
                            break;

                        case 'is_manufacturable':
                            $query->whereHas('product', fn($q) => $q->where('is_manufacturable', '=', $filterValue));
                            break;

                        case 'search':
                            $query->where(function ($q) use ($filterValue) {
                                $q->where('sku', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhere('name', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhereHas('product', function ($productQuery) use ($filterValue) {
                                        $productQuery->where('code', 'LIKE', '%' . $filterValue . '%')
                                            ->orWhere('name', 'LIKE', '%' . $filterValue . '%');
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
                message: 'An error occurred while fetching product variants-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific product variant by ID
     *
     * @param int $tenantId
     * @param int $productVariantId
     * @return ProductVariant
     * @throws Exception
     */
    public function show(int $tenantId, int $productVariantId): ProductVariant
    {
        try {
            return ProductVariant::where('tenant_id', '=', $tenantId)->findOrFail($productVariantId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product variant-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new product variant
     *
     * @param array $productVariantData
     * @return ProductVariant
     * @throws Exception
     */
    public function store(array $productVariantData): ProductVariant
    {
        try {
            $productVariant = new ProductVariant();
            $productVariant->tenant_id = $productVariantData['tenant_id'];
            $productVariant->product_id = $productVariantData['product_id'];
            $productVariant->sku = $productVariantData['sku'];
            $productVariant->name = $productVariantData['name'] ?? null;
            $productVariant->image = $productVariantData['image'] ?? null;
            $productVariant->selling_price = $productVariantData['selling_price'] ?? null;
            $productVariant->wholesale_price = $productVariantData['wholesale_price'] ?? null;
            $productVariant->compare_at_price = $productVariantData['compare_at_price'] ?? null;
            $productVariant->position = $productVariantData['position'] ?? 0;
            $productVariant->is_active = $productVariantData['is_active'];
            $productVariant->created_by = $productVariantData['created_by'];
            $productVariant->save();

            return $productVariant;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a product variant-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the product variant
     *
     * @param ProductVariant $productVariant
     * @param array $productVariantData
     * @return ProductVariant
     * @throws Exception
     */
    public function update(ProductVariant $productVariant, array $productVariantData): ProductVariant
    {
        try {
            if (isset($productVariantData['sku'])) $productVariant->sku = $productVariantData['sku'];
            if (array_key_exists('name', $productVariantData)) $productVariant->name = $productVariantData['name'];
            if (array_key_exists('image', $productVariantData)) $productVariant->image =
                $productVariantData['image'];
            if (array_key_exists('selling_price', $productVariantData)) $productVariant->selling_price =
                $productVariantData['selling_price'];
            if (array_key_exists('wholesale_price', $productVariantData)) $productVariant->wholesale_price =
                $productVariantData['wholesale_price'];
            if (array_key_exists('compare_at_price', $productVariantData)) $productVariant->compare_at_price =
                $productVariantData['compare_at_price'];
            if (isset($productVariantData['position'])) $productVariant->position = $productVariantData['position'];
            if (isset($productVariantData['is_active'])) $productVariant->is_active = $productVariantData['is_active'];
            $productVariant->updated_by = $productVariantData['updated_by'];
            $productVariant->save();

            return $productVariant;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the product variant-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the product variant
     *
     * @param ProductVariant $productVariant
     * @return bool
     * @throws Exception
     */
    public function destroy(ProductVariant $productVariant): bool
    {
        try {
            return (bool)$productVariant->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the product variant-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve all variants of a product, in display order
     *
     * @param int $productId
     * @return Collection
     * @throws Exception
     */
    public function forProduct(int $productId): Collection
    {
        try {
            return ProductVariant::where('product_id', '=', $productId)->orderBy('position')->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching product variants-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a product variant of a tenant and lock its row until the transaction ends,
     * so two stock changes on the same variant can't interleave
     *
     * @param int $tenantId
     * @param int $productVariantId
     * @param bool $withTrashed
     * @return ProductVariant
     * @throws Exception
     */
    public function showForUpdate(int $tenantId, int $productVariantId, bool $withTrashed = false): ProductVariant
    {
        try {
            return ProductVariant::where('tenant_id', '=', $tenantId)
                ->when($withTrashed, fn($query) => $query->withTrashed())
                ->lockForUpdate()
                ->findOrFail($productVariantId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product variant-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Set the stock balance and average cost of a (locked) product variant
     *
     * @param ProductVariant $productVariant
     * @param float $stockQuantity
     * @param float $averageCost
     * @return ProductVariant
     * @throws Exception
     */
    public function updateStock(
        ProductVariant $productVariant,
        float          $stockQuantity,
        float          $averageCost
    ): ProductVariant
    {
        try {
            $productVariant->stock_quantity = $stockQuantity;
            $productVariant->average_cost = $averageCost;
            $productVariant->save();

            return $productVariant;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the product variant stock-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Link a product variant to the option values that make it up
     *
     * @param ProductVariant $productVariant
     * @param array $optionValueIds
     * @return void
     * @throws Exception
     */
    public function syncOptionValues(ProductVariant $productVariant, array $optionValueIds): void
    {
        try {
            $productVariant->optionValues()->sync($optionValueIds);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while linking product variant option values-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve the tenant's variants with these IDs, deleted ones included, with their product
     *
     * @param int $tenantId
     * @param array $productVariantIds
     * @return Collection
     * @throws Exception
     */
    public function findMany(int $tenantId, array $productVariantIds): Collection
    {
        try {
            return ProductVariant::withTrashed()
                ->with([
                    'product:id,name,is_purchasable,is_manufacturable,is_active,deleted_at',
                ])
                ->where('tenant_id', '=', $tenantId)
                ->whereIn('id', $productVariantIds)
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching product variants-(repository): '
            );

            throw $exception;
        }
    }
}
