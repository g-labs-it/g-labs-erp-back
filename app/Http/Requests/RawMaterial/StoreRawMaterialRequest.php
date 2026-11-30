<?php

namespace App\Http\Requests\RawMaterial;

use App\Constants\ProductConstant;
use App\Constants\RawMaterialConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreRawMaterialRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating a raw material
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('raw_materials', 'name')
                    ->where('tenant_id', $this->user()->effectiveTenantId())
                    ->whereNull('deleted_at')
                    ->ignore($this->route('rawMaterialId')),
            ],
            'raw_material_category_id' => ['nullable', 'integer'],
            'unit' => ['required', 'string', Rule::in(ProductConstant::UNITS)],
            'reorder_level' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'opening_stock' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'opening_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'is_active' => [
                'required',
                'boolean',
                Rule::in([RawMaterialConstant::ACTIVE, RawMaterialConstant::INACTIVE]),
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
            'name.unique' => 'A raw material with this name already exists.',
        ];
    }
}
