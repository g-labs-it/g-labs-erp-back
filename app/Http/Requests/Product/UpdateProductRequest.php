<?php

namespace App\Http\Requests\Product;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateProductRequest extends StoreProductRequest
{
    /**
     *
     * Summary: Validation rules for updating a product
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'product_variants.*.id' => ['nullable', 'integer', 'distinct'],
        ]);
    }
}
