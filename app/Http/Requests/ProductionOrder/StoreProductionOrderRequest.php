<?php

namespace App\Http\Requests\ProductionOrder;

use App\Constants\CostTypeConstant;
use App\Constants\ProductionOrderConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreProductionOrderRequest extends BaseRequest
{
    /**
     *
     * Summary: Anyone who can create production orders may save a draft, but starting or completing
     * it at once (which moves stock) also needs the update production order status permission
     *
     * @return bool
     */
    public function authorize(): bool
    {
        $status = $this->input('status');

        return $status === null || $status === ''
            || (int)$status === ProductionOrderConstant::STATUS_DRAFT
            || $this->user()->can('update production order status');
    }

    /**
     *
     * Summary: Validation rules for creating a production order
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'product_variant_id' => ['required', 'integer'],
            'order_id' => ['nullable', 'integer'],
            'status' => ['nullable', 'integer', Rule::in(ProductionOrderConstant::CREATE_STATUSES)],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'planned_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'production_items' => ['required', 'array', 'min:1', 'max:' . ProductionOrderConstant::MAX_ITEMS],
            'production_items.*.raw_material_id' => ['required', 'integer', 'distinct'],
            'production_items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'production_costs' => ['nullable', 'array', 'max:' . CostTypeConstant::MAX_PRODUCTION_COSTS],
            'production_costs.*.cost_type_id' => ['required', 'integer'],
            'production_costs.*.supplier_id' => ['nullable', 'integer'],
            'production_costs.*.type' => [
                'required',
                'integer',
                Rule::in(array_keys(ProductionOrderConstant::COST_KINDS)),
            ],
            'production_costs.*.description' => ['nullable', 'string', 'max:255'],
            'production_costs.*.quantity' => ['nullable', 'numeric', 'gt:0', 'max:9999999'],
            'production_costs.*.amount' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'production_extras' => ['nullable', 'array', 'max:' . ProductionOrderConstant::MAX_EXTRA_COSTS],
            'production_extras.*.description' => ['required', 'string', 'max:255'],
            'production_extras.*.amount' => ['required', 'numeric', 'min:0', 'max:9999999999'],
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
            'production_items.required' => 'Add at least one raw material.',
            'production_items.min' => 'Add at least one raw material.',
            'production_items.*.raw_material_id.distinct' => 'This raw material is already on the order.',
            'production_items.*.quantity.gt' => 'The quantity must be more than zero.',
            'quantity.gt' => 'The quantity must be more than zero.',
        ];
    }
}
