<?php

namespace App\Repositories\Product;

use App\Helpers\ApiExceptionHelper;
use App\Models\Product;
use App\Models\ProductVariant;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class ProductRepository
{
    /**
     *
     * Summary: Retrieve all products with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            $query = Product::with([
                'category:id,name',
                'variants:id,product_id,sku,name,image,selling_price,wholesale_price,stock_quantity,is_active',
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

                        case 'is_purchasable':
                            $query->where('is_purchasable', '=', $filterValue);
                            break;

                        case 'is_manufacturable':
                            $query->where('is_manufacturable', '=', $filterValue);
                            break;

                        case 'product_category_id':
                            $query->where('product_category_id', '=', $filterValue);
                            break;

                        case 'is_active':
                            $query->where('is_active', '=', $filterValue);
                            break;

                        case 'search':
                            $query->where(function ($q) use ($filterValue) {
                                $q->where('code', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhere('name', 'LIKE', '%' . $filterValue . '%')
                                    ->orWhereHas('variants', function ($variantQuery) use ($filterValue) {
                                        $variantQuery->where('sku', 'LIKE', '%' . $filterValue . '%');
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
                message: 'An error occurred while fetching products-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific product by ID
     *
     * @param int $tenantId
     * @param int $productId
     * @return Product
     * @throws Exception
     */
    public function show(int $tenantId, int $productId): Product
    {
        try {
            return Product::where('tenant_id', '=', $tenantId)->findOrFail($productId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new product
     *
     * @param array $productData
     * @return Product
     * @throws Exception
     */
    public function store(array $productData): Product
    {
        try {
            $product = new Product();
            $product->tenant_id = $productData['tenant_id'];
            $product->product_category_id = $productData['product_category_id'] ?? null;
            $product->name = $productData['name'];
            $product->is_purchasable = $productData['is_purchasable'];
            $product->is_manufacturable = $productData['is_manufacturable'];
            $product->unit = $productData['unit'];
            $product->description = $productData['description'] ?? null;
            $product->remarks = $productData['remarks'] ?? null;
            $product->is_active = $productData['is_active'];
            $product->created_by = $productData['created_by'];
            $product->save();

            return $product;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a product-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the product
     *
     * @param Product $product
     * @param array $productData
     * @return Product
     * @throws Exception
     */
    public function update(Product $product, array $productData): Product
    {
        try {
            if (array_key_exists('product_category_id', $productData))
                $product->product_category_id = $productData['product_category_id'];
            if (isset($productData['name'])) $product->name = $productData['name'];
            if (isset($productData['is_purchasable'])) $product->is_purchasable = $productData['is_purchasable'];
            if (isset($productData['is_manufacturable'])) $product->is_manufacturable =
                $productData['is_manufacturable'];
            if (isset($productData['unit'])) $product->unit = $productData['unit'];
            if (array_key_exists('description', $productData)) $product->description = $productData['description'];
            if (array_key_exists('remarks', $productData)) $product->remarks = $productData['remarks'];
            if (isset($productData['is_active'])) $product->is_active = $productData['is_active'];
            $product->updated_by = $productData['updated_by'];
            $product->save();

            return $product;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the product-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the product
     *
     * @param Product $product
     * @return bool
     * @throws Exception
     */
    public function destroy(Product $product): bool
    {
        try {
            $product->variants()->delete();

            return (bool)$product->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the product-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Replace the options of a product (e.g. Colour, Size) and their values.
     * Returns the new value ids per option position, keyed by lower-cased value
     *
     * @param Product $product
     * @param array $options
     * @return array<int, array<string, int>>
     * @throws Exception
     */
    public function replaceOptions(Product $product, array $options): array
    {
        try {
            $product->options()->delete();

            $valueIds = [];

            foreach (array_values($options) as $optionPosition => $option) {
                $productOption = $product->options()->create([
                    'name' => trim($option['name']),
                    'position' => $optionPosition,
                ]);

                foreach (array_values($option['values']) as $valuePosition => $value) {
                    $productOptionValue = $productOption->values()->create([
                        'value' => trim($value),
                        'position' => $valuePosition,
                    ]);

                    $valueIds[$optionPosition][mb_strtolower(trim($value))] = $productOptionValue->id;
                }
            }

            return $valueIds;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while saving product options-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: All SKUs of a tenant that start with a prefix, deleted variants included,
     * so generated SKUs are never reused
     *
     * @param int $tenantId
     * @param string $prefix
     * @return array<int, string>
     * @throws Exception
     */
    public function skusStartingWith(int $tenantId, string $prefix): array
    {
        try {
            return ProductVariant::withTrashed()
                ->where('tenant_id', '=', $tenantId)
                ->where('sku', 'LIKE', $prefix . '%')
                ->pluck('sku')
                ->map(fn($sku) => mb_strtolower($sku))
                ->all();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching product SKUs-(repository): '
            );

            throw $exception;
        }
    }
}
