<?php

namespace App\Http\Requests\ProductCategory;

use App\Constants\ProductCategoryConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateProductCategoryRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for updating a product category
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
                Rule::unique('product_categories', 'name')
                    ->where('tenant_id', $this->user()->effectiveTenantId())
                    ->whereNull('deleted_at')
                    ->ignore($this->route('productCategoryId')),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => [
                'required',
                'boolean',
                Rule::in([ProductCategoryConstant::ACTIVE, ProductCategoryConstant::INACTIVE]),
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
            'name.unique' => 'A category with this name already exists.',
        ];
    }
}
