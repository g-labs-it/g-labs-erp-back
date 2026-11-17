<?php

namespace App\Http\Requests\SupplierBill;

use App\Constants\TenantSettingConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class UpdateSupplierBillRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for updating a supplier bill
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'bill_date' => [
                'required',
                'date',
                'before_or_equal:' . now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString(),
            ],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
