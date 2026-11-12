<?php

namespace App\Http\Requests\RawMaterial;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateRawMaterialRequest extends StoreRawMaterialRequest
{
    /**
     *
     * Summary: Validation rules for updating a raw material
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        unset($rules['opening_stock'], $rules['opening_cost']);

        return $rules;
    }
}
