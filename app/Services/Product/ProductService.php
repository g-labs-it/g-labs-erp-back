<?php

namespace App\Services\Product;

use App\Constants\ProductConstant;
use App\Constants\ProductVariantConstant;
use App\Constants\StockMovementConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Repositories\Product\ProductRepository;
use App\Repositories\ProductVariant\ProductVariantRepository;
use App\Services\StockMovement\StockMovementService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProductService
{
    protected ProductRepository $productRepository;
    protected ProductVariantRepository $productVariantRepository;
    protected StockMovementService $stockMovementService;

    private array $storedImages = [];
    private array $discardedImages = [];

    /**
     * @param ProductRepository $productRepository
     * @param ProductVariantRepository $productVariantRepository
     * @param StockMovementService $stockMovementService
     */
    public function __construct(
        ProductRepository        $productRepository,
        ProductVariantRepository $productVariantRepository,
        StockMovementService     $stockMovementService
    )
    {
        $this->productRepository = $productRepository;
        $this->productVariantRepository = $productVariantRepository;
        $this->stockMovementService = $stockMovementService;
    }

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
            $search = $search ?? [];
            $search['tenant_id'] = TenantContextHelper::requireTenantId();

            return $this->productRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching products-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific product by ID
     *
     * @param int $productId
     * @return Product
     * @throws Exception
     */
    public function show(int $productId): Product
    {
        try {
            $product = $this->productRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                productId: $productId
            );

            $product->load(
                'category:id,name',
                'options.values',
                'variants.optionValues:id,product_option_id,value',
                'createdBy:id,name',
                'updatedBy:id,name'
            );

            return $product;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a product-(service): '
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
     * @throws Throwable
     */
    public function store(array $productData): Product
    {
        try {
            DB::beginTransaction();

            $productData['tenant_id'] = TenantContextHelper::requireTenantId();
            $productData['is_active'] = $productData['is_active'] ?? ProductConstant::ACTIVE;
            $productData['created_by'] = Auth::id() ?? null;

            $this->storedImages = [];
            $this->discardedImages = [];

            $product = $this->productRepository->store($productData);

            $optionValueIds = $this->productRepository->replaceOptions($product, $productData['product_options'] ?? []);

            $takenSkus = $this->productRepository->skusStartingWith($product->tenant_id, $product->code . '-');

            foreach (array_values($productData['product_variants']) as $position => $variantData) {
                $this->createVariant($product, $variantData, $position, $optionValueIds, $takenSkus);
            }

            DB::commit();

            return $product;

        } catch (Exception $exception) {
            $this->removeStoredImages();

            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a product-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the product
     *
     * @param int $productId
     * @param array $productData
     * @return Product
     * @throws Throwable
     */
    public function update(int $productId, array $productData): Product
    {
        try {
            DB::beginTransaction();

            $product = $this->productRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                productId: $productId
            );

            $productData['updated_by'] = Auth::id() ?? null;

            $this->storedImages = [];
            $this->discardedImages = [];

            $existingVariants = $this->productVariantRepository->forProduct($product->id)->keyBy('id');
            $keptVariantIds = [];

            foreach (array_values($productData['product_variants']) as $index => $variantData) {
                if (empty($variantData['id'])) {
                    continue;
                }

                if (!$existingVariants->has((int)$variantData['id'])) {
                    throw ValidationException::withMessages([
                        'product_variants.' . $index . '.id' => 'This variant does not belong to the product.',
                    ]);
                }

                $keptVariantIds[] = (int)$variantData['id'];
            }

            $removedVariants = $existingVariants->except($keptVariantIds);

            foreach ($removedVariants as $removedVariant) {
                if ((float)$removedVariant->stock_quantity != 0) {
                    throw ValidationException::withMessages([
                        'product_variants' => 'Variant ' . $removedVariant->sku . ' still has stock. Adjust it to zero '
                            . 'or mark it inactive instead of removing it.',
                    ]);
                }
            }

            $product = $this->productRepository->update($product, $productData);

            $optionValueIds = $this->productRepository->replaceOptions($product, $productData['product_options'] ?? []);

            foreach ($removedVariants as $removedVariant) {
                $this->productVariantRepository->destroy($removedVariant);
            }

            $takenSkus = $this->productRepository->skusStartingWith($product->tenant_id, $product->code . '-');

            foreach (array_values($productData['product_variants']) as $position => $variantData) {
                if (empty($variantData['id'])) {
                    $this->createVariant($product, $variantData, $position, $optionValueIds, $takenSkus);
                    continue;
                }

                $this->updateVariant(
                    $existingVariants->get((int)$variantData['id']),
                    $variantData,
                    $position,
                    $optionValueIds
                );
            }

            DB::commit();

            Storage::disk('public')->delete($this->discardedImages);

            return $product;

        } catch (Exception $exception) {
            $this->removeStoredImages();

            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the product-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the product
     *
     * @param int $productId
     * @return bool
     * @throws Throwable
     */
    public function destroy(int $productId): bool
    {
        try {
            $product = $this->productRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                productId: $productId
            );

            return $this->productRepository->destroy($product);

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while deleting the product-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Create one variant of a product, link its option values and book its opening stock
     *
     * @param Product $product
     * @param array $variantData
     * @param int $position
     * @param array $optionValueIds
     * @param array $takenSkus
     * @return void
     * @throws Throwable
     */
    private function createVariant(
        Product $product,
        array   $variantData,
        int     $position,
        array   $optionValueIds,
        array   &$takenSkus
    ): void
    {
        $sku = trim($variantData['sku'] ?? '');

        if ($sku === '') {
            $sku = $this->nextSku($product->code, $takenSkus);
        }

        $takenSkus[] = mb_strtolower($sku);

        $productVariant = $this->productVariantRepository->store([
            'tenant_id' => $product->tenant_id,
            'product_id' => $product->id,
            'sku' => $sku,
            'name' => $this->variantName($variantData),
            'image' => $this->storeImage($variantData['image'] ?? null, $product->tenant_id),
            'selling_price' => $variantData['selling_price'] ?? null,
            'wholesale_price' => $variantData['wholesale_price'] ?? null,
            'compare_at_price' => $variantData['compare_at_price'] ?? null,
            'position' => $position,
            'is_active' => $variantData['is_active'] ?? ProductVariantConstant::ACTIVE,
            'created_by' => Auth::id() ?? null,
        ]);

        $this->productVariantRepository->syncOptionValues(
            productVariant: $productVariant,
            optionValueIds: $this->optionValueIdsFor($variantData, $optionValueIds)
        );

        if (!empty($variantData['opening_stock']) && (float)$variantData['opening_stock'] > 0) {
            $this->stockMovementService->store([
                'product_variant_id' => $productVariant->id,
                'type' => StockMovementConstant::TYPE_OPENING,
                'quantity' => $variantData['opening_stock'],
                'unit_cost' => $variantData['opening_cost'] ?? null,
                'remarks' => 'Opening stock',
            ]);
        }

    }

    /**
     *
     * Summary: Update one existing variant of a product and relink its option values
     *
     * @param ProductVariant $productVariant
     * @param array $variantData
     * @param int $position
     * @param array $optionValueIds
     * @return void
     * @throws Exception
     */
    private function updateVariant(
        ProductVariant $productVariant,
        array          $variantData,
        int            $position,
        array          $optionValueIds
    ): void
    {
        $productVariantData = [
            'sku' => trim($variantData['sku'] ?? '') ?: $productVariant->sku,
            'name' => $this->variantName($variantData),
            'selling_price' => $variantData['selling_price'] ?? null,
            'wholesale_price' => $variantData['wholesale_price'] ?? null,
            'compare_at_price' => $variantData['compare_at_price'] ?? null,
            'position' => $position,
            'is_active' => $variantData['is_active'] ?? $productVariant->is_active,
            'updated_by' => Auth::id() ?? null,
        ];

        if (!empty($variantData['remove_image']) || ($variantData['image'] ?? null) instanceof UploadedFile) {
            if ($productVariant->image) {
                $this->discardedImages[] = $productVariant->image;
            }

            $productVariantData['image'] = $this->storeImage($variantData['image'] ?? null, $productVariant->tenant_id);
        }

        $productVariant = $this->productVariantRepository->update($productVariant, $productVariantData);

        $this->productVariantRepository->syncOptionValues(
            productVariant: $productVariant,
            optionValueIds: $this->optionValueIdsFor($variantData, $optionValueIds)
        );

    }

    /**
     *
     * Summary: Display name of a variant from its option values, e.g. "Black / Small"
     *
     * @param array $variantData
     * @return string|null
     */
    private function variantName(array $variantData): string|null
    {
        $values = array_map('trim', $variantData['option_values'] ?? []);

        return $values ? implode(' / ', $values) : null;
    }

    /**
     *
     * Summary: Option value ids of a variant, matched by option position and value
     *
     * @param array $variantData
     * @param array $optionValueIds
     * @return array<int, int>
     */
    private function optionValueIdsFor(array $variantData, array $optionValueIds): array
    {
        $ids = [];

        foreach (array_values($variantData['option_values'] ?? []) as $optionPosition => $value) {
            $ids[] = $optionValueIds[$optionPosition][mb_strtolower(trim($value))];
        }

        return $ids;
    }

    /**
     *
     * Summary: Next free generated SKU for a product, e.g. PRD-00001-01
     *
     * @param string $productCode
     * @param array $takenSkus
     * @return string
     */
    private function nextSku(string $productCode, array $takenSkus): string
    {
        $number = 1;

        do {
            $sku = $productCode . '-' . str_pad($number, 2, '0', STR_PAD_LEFT);
            $number++;

        } while (in_array(mb_strtolower($sku), $takenSkus, true));

        return $sku;
    }

    /**
     *
     * Summary: Store an uploaded variant image on the public disk, per tenant
     *
     * @param mixed $image
     * @param int $tenantId
     * @return string|null
     */
    private function storeImage(mixed $image, int $tenantId): string|null
    {
        if (!$image instanceof UploadedFile) {
            return null;
        }

        $path = $image->store(ProductVariantConstant::IMAGE_DIRECTORY . '/' . $tenantId, 'public');
        $this->storedImages[] = $path;

        return $path;
    }

    /**
     *
     * Summary: Remove images written by a save that failed
     *
     * @return void
     */
    private function removeStoredImages(): void
    {
        if ($this->storedImages) {
            Storage::disk('public')->delete($this->storedImages);
        }

        $this->storedImages = [];
    }
}
