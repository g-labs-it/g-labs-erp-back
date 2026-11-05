<?php

namespace App\Http\Requests\Order;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateOrderRequest extends StoreOrderRequest
{
    /**
     *
     * Summary: Validation rules for updating an order
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $rules = array_merge(parent::rules(), [
            'order_items.*.id' => ['nullable', 'integer', 'distinct'],
        ]);

        unset($rules['status']);

        return $rules;
    }
}
