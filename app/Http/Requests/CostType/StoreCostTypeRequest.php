<?php

namespace App\Http\Requests\CostType;

use App\Constants\CostTypeConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreCostTypeRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating a cost type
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
                Rule::unique('cost_types', 'name')
                    ->where('tenant_id', $this->user()->effectiveTenantId())
                    ->whereNull('deleted_at')
                    ->ignore($this->route('costTypeId')),
            ],
            'is_active' => ['nullable', 'boolean', Rule::in([CostTypeConstant::ACTIVE, CostTypeConstant::INACTIVE])],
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
            'name.unique' => 'A cost type with this name already exists.',
        ];
    }
}
