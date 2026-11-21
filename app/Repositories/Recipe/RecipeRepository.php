<?php

namespace App\Repositories\Recipe;

use App\Constants\ProductionOrderConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\Recipe;
use App\Models\RecipeCost;
use App\Models\RecipeItem;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class RecipeRepository
{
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
            $query = Recipe::with([
                'productVariant:id,product_id,sku,name,image,selling_price,average_cost,deleted_at',
                'productVariant.product:id,code,name,unit,is_manufacturable,deleted_at',
                'items.rawMaterial:id,code,name,unit,average_cost,stock_quantity,is_active,deleted_at',
                'costs.costType:id,name,is_active,deleted_at',
                'costs.supplier:id,code,name,is_active,deleted_at',
            ])->withCount([
                'items',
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

                        case 'is_active':
                            $query->where('is_active', '=', $filterValue);
                            break;

                        case 'product_variant_id':
                            $query->where('product_variant_id', '=', $filterValue);
                            break;

                        case 'raw_material_id':
                            $query->whereHas('items', function ($itemQuery) use ($filterValue) {
                                $itemQuery->where('raw_material_id', '=', $filterValue);
                            });
                            break;

                        case 'search':
                            $query->whereHas('productVariant', function ($variantQuery) use ($filterValue) {
                                $variantQuery->withTrashed()
                                    ->where(function ($q) use ($filterValue) {
                                        $q->where('sku', 'LIKE', '%' . $filterValue . '%')
                                            ->orWhere('name', 'LIKE', '%' . $filterValue . '%')
                                            ->orWhereHas('product', function ($productQuery) use ($filterValue) {
                                                $productQuery->where('code', 'LIKE', '%' . $filterValue . '%')
                                                    ->orWhere('name', 'LIKE', '%' . $filterValue . '%');
                                            });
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
                message: 'An error occurred while fetching recipes-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific recipe by ID
     *
     * @param int $tenantId
     * @param int $recipeId
     * @return Recipe
     * @throws Exception
     */
    public function show(int $tenantId, int $recipeId): Recipe
    {
        try {
            return Recipe::with([
                'productVariant:id,product_id,sku,name,image,selling_price,average_cost,deleted_at',
                'productVariant.product:id,code,name,unit,is_manufacturable,deleted_at',
                'items.rawMaterial:id,code,name,unit,average_cost,stock_quantity,is_active,deleted_at',
                'costs.costType:id,name,is_active,deleted_at',
                'costs.supplier:id,code,name,is_active,deleted_at',
                'createdBy:id,name',
                'updatedBy:id,name',
            ])->where('tenant_id', '=', $tenantId)->findOrFail($recipeId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a recipe-(repository): '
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
     * @throws Exception
     */
    public function store(array $recipeData): Recipe
    {
        try {
            $recipe = new Recipe();
            $recipe->tenant_id = $recipeData['tenant_id'];
            $recipe->product_variant_id = $recipeData['product_variant_id'];
            $recipe->remarks = $recipeData['remarks'] ?? null;
            $recipe->is_active = $recipeData['is_active'];
            $recipe->created_by = $recipeData['created_by'];
            $recipe->save();

            return $recipe;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a recipe-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the recipe
     *
     * @param Recipe $recipe
     * @param array $recipeData
     * @return Recipe
     * @throws Exception
     */
    public function update(Recipe $recipe, array $recipeData): Recipe
    {
        try {
            if (isset($recipeData['product_variant_id'])) $recipe->product_variant_id =
                $recipeData['product_variant_id'];
            if (array_key_exists('remarks', $recipeData)) $recipe->remarks = $recipeData['remarks'];
            if (isset($recipeData['is_active'])) $recipe->is_active = $recipeData['is_active'];
            $recipe->updated_by = $recipeData['updated_by'];
            $recipe->save();

            return $recipe;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the recipe-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Delete the recipe
     *
     * @param Recipe $recipe
     * @return bool
     * @throws Exception
     */
    public function destroy(Recipe $recipe): bool
    {
        try {
            return (bool)$recipe->delete();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the recipe-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Replace the recipe's items with the given ones, in order
     *
     * @param Recipe $recipe
     * @param array $recipeItems
     * @return void
     * @throws Exception
     */
    public function replaceItems(Recipe $recipe, array $recipeItems): void
    {
        try {
            RecipeItem::where('recipe_id', '=', $recipe->id)->delete();

            foreach (array_values($recipeItems) as $position => $recipeItemData) {
                $recipeItem = new RecipeItem();
                $recipeItem->recipe_id = $recipe->id;
                $recipeItem->raw_material_id = $recipeItemData['raw_material_id'];
                $recipeItem->quantity = $recipeItemData['quantity'];
                $recipeItem->position = $position;
                $recipeItem->save();
            }

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while saving recipe items-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Replace the recipe's cost lines with the given ones
     *
     * @param Recipe $recipe
     * @param array $recipeCosts
     * @return void
     * @throws Exception
     */
    public function replaceCosts(Recipe $recipe, array $recipeCosts): void
    {
        try {
            RecipeCost::where('recipe_id', '=', $recipe->id)->delete();

            foreach (array_values($recipeCosts) as $position => $recipeCostData) {
                $recipeCost = new RecipeCost();
                $recipeCost->recipe_id = $recipe->id;
                $recipeCost->cost_type_id = $recipeCostData['cost_type_id'];
                $recipeCost->type = (int)($recipeCostData['type'] ?? ProductionOrderConstant::COST_PER_UNIT);
                $recipeCost->supplier_id = $recipeCostData['supplier_id'] ?? null;
                $recipeCost->amount = $recipeCost->type === ProductionOrderConstant::COST_SALARY
                    ? 0
                    : round((float)$recipeCostData['amount'], 2);
                $recipeCost->position = $position;
                $recipeCost->save();
            }

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while saving recipe costs-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Count the recipes that use a raw material
     *
     * @param int $rawMaterialId
     * @return int
     * @throws Exception
     */
    public function countUsingRawMaterial(int $rawMaterialId): int
    {
        try {
            return Recipe::whereHas('items', function ($itemQuery) use ($rawMaterialId) {
                $itemQuery->where('raw_material_id', '=', $rawMaterialId);
            })->count();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting recipes-(repository): '
            );

            throw $exception;
        }
    }
}
