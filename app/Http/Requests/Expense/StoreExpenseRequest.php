<?php

namespace App\Http\Requests\Expense;

use App\Constants\OrderPaymentConstant;
use App\Constants\TenantSettingConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreExpenseRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for recording an expense
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'expense_category_id' => ['required', 'integer'],
            'expense_date' => [
                'required',
                'date',
                'before_or_equal:' . now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString(),
            ],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'payment_method' => ['required', 'integer', Rule::in(array_keys(OrderPaymentConstant::METHODS))],
            'reference' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:1000'],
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
            'expense_category_id.required' => 'Select a category.',
            'amount.gt' => 'The amount must be more than zero.',
            'expense_date.before_or_equal' => 'The expense date can\'t be in the future.',
        ];
    }
}
