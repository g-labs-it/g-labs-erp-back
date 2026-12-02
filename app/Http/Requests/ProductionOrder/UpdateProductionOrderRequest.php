<?php

namespace App\Http\Requests\ProductionOrder;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateProductionOrderRequest extends StoreProductionOrderRequest
{
    /**
     *
     * Summary: Validation rules for updating a production order
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['status']);

        $rules['production_items.*.id'] = ['nullable', 'integer'];
        $rules['production_costs.*.id'] = ['nullable', 'integer'];

        return $rules;
    }
}
