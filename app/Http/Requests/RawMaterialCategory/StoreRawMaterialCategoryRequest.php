<?php

namespace App\Http\Requests\RawMaterialCategory;

use App\Constants\RawMaterialCategoryConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreRawMaterialCategoryRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating a raw material category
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
                Rule::unique('raw_material_categories', 'name')
                    ->where('tenant_id', $this->user()->effectiveTenantId())
                    ->whereNull('deleted_at')
                    ->ignore($this->route('rawMaterialCategoryId')),
            ],
            'is_active' => [
                'nullable',
                'boolean',
                Rule::in([RawMaterialCategoryConstant::ACTIVE, RawMaterialCategoryConstant::INACTIVE]),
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
            'name.unique' => 'A raw material category with this name already exists.',
        ];
    }
}
