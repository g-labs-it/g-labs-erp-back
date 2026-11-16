<?php

namespace App\Http\Requests\Quotation;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateQuotationRequest extends StoreQuotationRequest
{
    /**
     *
     * Summary: Validation rules for updating a quotation
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'quotation_items.*.id' => ['nullable', 'integer', 'distinct'],
            'quotation_items.*.customizations.*.id' => ['nullable', 'integer'],
        ]);
    }
}
