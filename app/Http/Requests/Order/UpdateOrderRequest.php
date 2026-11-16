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
            'order_items.*.customizations.*.id' => ['nullable', 'integer'],
        ]);

        // Payments of an existing order are recorded from the order itself, not by editing it
        unset(
            $rules['status'],
            $rules['paid_amount'],
            $rules['advance_payment_method'],
            $rules['advance_reference'],
            $rules['quotation_id']
        );

        return $rules;
    }
}
