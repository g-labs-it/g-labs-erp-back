<?php

namespace App\Http\Requests\Supplier;

use Illuminate\Contracts\Validation\ValidationRule;

class UpdateSupplierRequest extends StoreSupplierRequest
{
    /**
     *
     * Summary: Validation rules for updating a supplier
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return parent::rules();
    }
}
