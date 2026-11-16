<?php

namespace App\Http\Requests\Customization;

use App\Constants\CustomizationConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreCustomizationRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating a customization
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
                Rule::unique('customizations', 'name')
                    ->where('tenant_id', $this->user()->effectiveTenantId())
                    ->whereNull('deleted_at')
                    ->ignore($this->route('customizationId')),
            ],
            'charge_type' => ['required', 'integer', Rule::in(array_keys(CustomizationConstant::CHARGE_TYPES))],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'is_active' => [
                'nullable',
                'boolean',
                Rule::in([CustomizationConstant::ACTIVE, CustomizationConstant::INACTIVE]),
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
            'name.unique' => 'A customization with this name already exists.',
        ];
    }
}
