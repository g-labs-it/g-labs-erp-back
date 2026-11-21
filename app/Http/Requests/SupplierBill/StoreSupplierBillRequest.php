<?php

namespace App\Http\Requests\SupplierBill;

use App\Constants\SupplierBillConstant;
use App\Constants\TenantSettingConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreSupplierBillRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating a supplier bill
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => ['required', 'integer'],
            'bill_date' => [
                'required',
                'date',
                'before_or_equal:' . now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString(),
            ],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'production_order_cost_ids' => ['required', 'array', 'min:1', 'max:' . SupplierBillConstant::MAX_LINES],
            'production_order_cost_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /**
     *
     * Summary: Custom validation messages
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Select a supplier.',
            'bill_date.before_or_equal' => 'The bill date can\'t be in the future.',
            'production_order_cost_ids.required' => 'Choose at least one step to bill.',
            'production_order_cost_ids.min' => 'Choose at least one step to bill.',
        ];
    }
}
