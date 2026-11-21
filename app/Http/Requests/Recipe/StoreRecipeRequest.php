<?php

namespace App\Http\Requests\Recipe;

use App\Constants\CostTypeConstant;
use App\Constants\ProductionOrderConstant;
use App\Constants\RecipeConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreRecipeRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating a recipe
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'product_variant_id' => [
                'required',
                'integer',
                Rule::unique('recipes', 'product_variant_id')
                    ->where('tenant_id', $this->user()->effectiveTenantId())
                    ->whereNull('deleted_at')
                    ->ignore($this->route('recipeId')),
            ],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean', Rule::in([RecipeConstant::ACTIVE, RecipeConstant::INACTIVE])],
            'recipe_items' => ['required', 'array', 'min:1', 'max:' . RecipeConstant::MAX_ITEMS],
            'recipe_items.*.raw_material_id' => ['required', 'integer', 'distinct'],
            'recipe_items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'recipe_costs' => ['nullable', 'array', 'max:' . CostTypeConstant::MAX_RECIPE_COSTS],
            'recipe_costs.*.cost_type_id' => ['required', 'integer'],
            'recipe_costs.*.type' => [
                'nullable',
                'integer',
                Rule::in(array_keys(ProductionOrderConstant::COST_KINDS)),
            ],
            'recipe_costs.*.supplier_id' => ['nullable', 'integer'],
            'recipe_costs.*.amount' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ];
    }

    /**
     *
     * Summary: Custom validation messages
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_variant_id.unique' => 'This product already has a recipe. Edit that one instead.',
            'recipe_items.required' => 'Add at least one raw material.',
            'recipe_items.min' => 'Add at least one raw material.',
            'recipe_items.*.raw_material_id.distinct' => 'This raw material is already on the recipe.',
            'recipe_items.*.quantity.gt' => 'The quantity must be more than zero.',
        ];
    }
}
