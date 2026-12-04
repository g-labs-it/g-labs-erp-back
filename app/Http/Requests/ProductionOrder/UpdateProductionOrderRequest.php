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

        $rules['production_items.*.id'] = ['nullable', 'integer', 'distinct'];
        $rules['production_costs.*.id'] = ['nullable', 'integer', 'distinct'];

        return $rules;
    }

    /**
     *
     * Summary: Custom validation messages
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return parent::messages() + [
                'production_items.*.id.distinct' => 'This raw material line is on the order twice. Reload and try again.',
                'production_costs.*.id.distinct' => 'This step line is on the order twice. Reload and try again.',
            ];
    }
}
