<?php

namespace App\Http\Requests\ExpenseCategory;

use App\Constants\ExpenseCategoryConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreExpenseCategoryRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating an expense category
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('expense_categories', 'name')
                    ->where('tenant_id', $this->user()->effectiveTenantId())
                    ->whereNull('deleted_at')
                    ->ignore($this->route('expenseCategoryId')),
            ],
            'is_active' => [
                'nullable',
                'boolean',
                Rule::in([ExpenseCategoryConstant::ACTIVE, ExpenseCategoryConstant::INACTIVE]),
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
            'name.unique' => 'An expense category with this name already exists.',
        ];
    }
}
