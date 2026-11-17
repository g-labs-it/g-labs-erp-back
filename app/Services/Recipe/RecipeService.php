<?php

namespace App\Services\Recipe;

use App\Constants\ProductionOrderConstant;
use App\Constants\RecipeConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\Recipe;
use App\Repositories\ProductVariant\ProductVariantRepository;
use App\Repositories\RawMaterial\RawMaterialRepository;
use App\Repositories\Recipe\RecipeRepository;
use App\Services\CostType\CostTypeService;
use App\Services\Supplier\SupplierService;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class RecipeService
{
    protected RecipeRepository $recipeRepository;
    protected ProductVariantRepository $productVariantRepository;
    protected RawMaterialRepository $rawMaterialRepository;
    protected CostTypeService $costTypeService;
    protected SupplierService $supplierService;

    /**
     * @param RecipeRepository $recipeRepository
     * @param ProductVariantRepository $productVariantRepository
     * @param RawMaterialRepository $rawMaterialRepository
     * @param CostTypeService $costTypeService
     * @param SupplierService $supplierService
     */
    public function __construct(
        RecipeRepository         $recipeRepository,
        ProductVariantRepository $productVariantRepository,
        RawMaterialRepository    $rawMaterialRepository,
        CostTypeService          $costTypeService,
        SupplierService          $supplierService
    )
    {
        $this->supplierService = $supplierService;
        $this->costTypeService = $costTypeService;
        $this->recipeRepository = $recipeRepository;
        $this->productVariantRepository = $productVariantRepository;
        $this->rawMaterialRepository = $rawMaterialRepository;
    }

    /**
     *
     * Summary: Retrieve all recipes with pagination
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

            return $this->recipeRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching recipes-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific recipe by ID
     *
     * @param int $recipeId
     * @return Recipe
     * @throws Exception
     */
    public function show(int $recipeId): Recipe
    {
        try {
            return $this->recipeRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                recipeId: $recipeId
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a recipe-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Store a new recipe
     *
     * @param array $recipeData
     * @return Recipe
     * @throws Throwable
     */
    public function store(array $recipeData): Recipe
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();

            $this->ensureManufacturableVariant(
                tenantId: $tenantId,
                productVariantId: (int)$recipeData['product_variant_id']
            );
            $this->ensureRawMaterials(
                tenantId: $tenantId,
                recipeItems: $recipeData['recipe_items']
            );
            $this->ensureDistinctCosts($recipeData['recipe_costs'] ?? []);

            $this->costTypeService->ensureUsable(
                tenantId: $tenantId,
                costLines: $recipeData['recipe_costs'] ?? [],
                field: 'recipe_costs'
            );

            $this->supplierService->ensureStepSuppliers(
                tenantId: $tenantId,
                costLines: $recipeData['recipe_costs'] ?? [],
                field: 'recipe_costs',
                currentSupplierIds: []
            );

            $recipeData['tenant_id'] = $tenantId;
            $recipeData['is_active'] = $recipeData['is_active'] ?? RecipeConstant::ACTIVE;
            $recipeData['created_by'] = Auth::id() ?? null;

            $recipe = $this->recipeRepository->store($recipeData);

            $this->recipeRepository->replaceItems($recipe, $recipeData['recipe_items']);
            $this->recipeRepository->replaceCosts($recipe, $recipeData['recipe_costs'] ?? []);

            DB::commit();

            return $this->recipeRepository->show(
                tenantId: $tenantId,
                recipeId: $recipe->id
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while creating a recipe-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the recipe
     *
     * @param int $recipeId
     * @param array $recipeData
     * @return Recipe
     * @throws Throwable
     */
    public function update(int $recipeId, array $recipeData): Recipe
    {
        try {
            DB::beginTransaction();

            $tenantId = TenantContextHelper::requireTenantId();

            $recipe = $this->recipeRepository->show(
                tenantId: $tenantId,
                recipeId: $recipeId
            );

            if ((int)$recipeData['product_variant_id'] !== $recipe->product_variant_id) {
                $this->ensureManufacturableVariant(
                    tenantId: $tenantId,
                    productVariantId: (int)$recipeData['product_variant_id']
                );
            }
            $this->ensureRawMaterials(
                tenantId: $tenantId,
                recipeItems: $recipeData['recipe_items']
            );
            $this->ensureDistinctCosts($recipeData['recipe_costs'] ?? []);

            $this->costTypeService->ensureUsable(
                tenantId: $tenantId,
                costLines: $recipeData['recipe_costs'] ?? [],
                field: 'recipe_costs'
            );

            $this->supplierService->ensureStepSuppliers(
                tenantId: $tenantId,
                costLines: $recipeData['recipe_costs'] ?? [],
                field: 'recipe_costs',
                currentSupplierIds: $recipe->costs()->pluck('supplier_id')->filter()->unique()->values()->all()
            );

            $recipeData['updated_by'] = Auth::id() ?? null;

            $this->recipeRepository->update($recipe, $recipeData);
            $this->recipeRepository->replaceItems($recipe, $recipeData['recipe_items']);
            $this->recipeRepository->replaceCosts($recipe, $recipeData['recipe_costs'] ?? []);

            DB::commit();

            return $this->recipeRepository->show(
                tenantId: $tenantId,
                recipeId: $recipe->id
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::rollback(
                exception: $exception,
                message: 'An error occurred while updating the recipe-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the recipe
     *
     * @param int $recipeId
     * @return bool
     * @throws Exception
     */
    public function destroy(int $recipeId): bool
    {
        try {
            $recipe = $this->recipeRepository->show(
                tenantId: TenantContextHelper::requireTenantId(),
                recipeId: $recipeId
            );

            return $this->recipeRepository->destroy($recipe);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the recipe-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Refuse a variant that isn't the tenant's, is deleted, or whose product isn't
     * manufactured
     *
     * @param int $tenantId
     * @param int $productVariantId
     * @return void
     * @throws Exception
     */
    private function ensureManufacturableVariant(int $tenantId, int $productVariantId): void
    {
        $productVariant = $this->productVariantRepository->findMany(
            tenantId: $tenantId,
            productVariantIds: [$productVariantId]
        )->first();

        if (!$productVariant || $productVariant->trashed() || !$productVariant->product
            || $productVariant->product->trashed()) {
            throw ValidationException::withMessages([
                'product_variant_id' => 'Select a product.',
            ]);
        }

        if (!$productVariant->product->is_manufacturable) {
            throw ValidationException::withMessages([
                'product_variant_id' => $productVariant->product->name . ' is not a manufactured product. '
                    . 'Tick "Manufactured" on the product first.',
            ]);
        }
    }

    /**
     *
     * Summary: Refuse raw materials that aren't the tenant's or are deleted; inactive ones are allowed
     *
     * @param int $tenantId
     * @param array $recipeItems
     * @return void
     * @throws Exception
     */
    private function ensureRawMaterials(int $tenantId, array $recipeItems): void
    {
        $recipeItems = array_values($recipeItems);

        $rawMaterials = $this->rawMaterialRepository->findMany(
            tenantId: $tenantId,
            rawMaterialIds: array_column($recipeItems, 'raw_material_id')
        )->keyBy('id');

        foreach ($recipeItems as $index => $recipeItemData) {
            $rawMaterial = $rawMaterials->get((int)$recipeItemData['raw_material_id']);

            if (!$rawMaterial) {
                throw ValidationException::withMessages([
                    'recipe_items.' . $index . '.raw_material_id' => 'Select a raw material.',
                ]);
            }

            if ($rawMaterial->trashed()) {
                throw ValidationException::withMessages([
                    'recipe_items.' . $index . '.raw_material_id' => $rawMaterial->name
                        . ' has been deleted. Remove it from the recipe.',
                ]);
            }
        }
    }

    /**
     *
     * Summary: A cost type may be on a recipe once per unit and once for the batch (e.g. printing
     * per unit and a printing setup charge), not twice the same way
     *
     * @param array $recipeCosts
     * @return void
     * @throws ValidationException
     */
    private function ensureDistinctCosts(array $recipeCosts): void
    {
        $seen = [];

        foreach (array_values($recipeCosts) as $index => $recipeCostData) {
            $key = (int)$recipeCostData['cost_type_id'] . '-'
                . (int)($recipeCostData['type'] ?? ProductionOrderConstant::COST_PER_UNIT);

            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    'recipe_costs.' . $index . '.cost_type_id' => 'This cost is already on the recipe.',
                ]);
            }

            $seen[$key] = true;
        }
    }
}
