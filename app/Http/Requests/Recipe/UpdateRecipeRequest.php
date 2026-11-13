<?php

namespace App\Http\Requests\Recipe;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateRecipeRequest extends StoreRecipeRequest
{
    /**
     *
     * Summary: Validation rules for updating a recipe
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return parent::rules();
    }
}
