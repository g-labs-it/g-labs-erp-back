<?php

namespace App\Http\Requests\SupplierBillPayment;

use App\Constants\OrderPaymentConstant;
use App\Constants\TenantSettingConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreSupplierBillPaymentRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for recording a supplier bill payment
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'payment_method' => ['required', 'integer', Rule::in(array_keys(OrderPaymentConstant::METHODS))],
            'reference' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'paid_at' => [
                'required',
                'date',
                'before_or_equal:' . now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString(),
            ],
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
            'amount.gt' => 'The amount must be more than zero.',
            'paid_at.before_or_equal' => 'The payment date can\'t be in the future.',
        ];
    }
}
