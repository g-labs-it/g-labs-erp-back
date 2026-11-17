<?php

namespace App\Http\Requests\ProductionOrder;

use App\Constants\ProductionOrderConstant;
use App\Constants\TenantSettingConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreProductionMaterialReturnRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for returning unused raw materials of a production order
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'returned_date' => [
                'required',
                'date',
                'before_or_equal:' . now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString(),
            ],
            'remarks' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1', 'max:' . ProductionOrderConstant::MAX_ITEMS],
            'items.*.production_order_item_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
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
            'items.required' => 'Enter the quantity of at least one raw material.',
            'items.min' => 'Enter the quantity of at least one raw material.',
            'items.*.production_order_item_id.distinct' => 'This raw material is listed twice.',
            'items.*.quantity.gt' => 'The quantity must be more than zero.',
            'returned_date.before_or_equal' => 'The date can\'t be in the future.',
        ];
    }
}
