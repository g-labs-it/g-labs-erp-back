<?php

namespace App\Http\Requests\Purchase;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdatePurchaseRequest extends StorePurchaseRequest
{
    /**
     *
     * Summary: The status isn't changed by an update, so no extra permission is needed
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     *
     * Summary: Validation rules for updating a purchase. The status only changes through the
     * status endpoint, so it is dropped here
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $rules = array_merge(parent::rules(), [
            'purchase_items.*.id' => ['nullable', 'integer', 'distinct'],
        ]);

        unset($rules['status']);

        return $rules;
    }
}
