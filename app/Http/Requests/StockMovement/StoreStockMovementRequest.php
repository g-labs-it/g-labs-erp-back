<?php

namespace App\Http\Requests\StockMovement;

use App\Constants\StockMovementConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreStockMovementRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for recording a manual stock movement (stock in or adjustment)
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $isStockIn = (int)$this->input('type') === StockMovementConstant::TYPE_STOCK_IN;

        return [
            'product_variant_id' => ['required', 'integer'],
            'type' => ['required', 'integer', Rule::in(StockMovementConstant::MANUAL_TYPES)],
            'quantity' => $isStockIn
                ? ['required', 'numeric', 'gt:0', 'max:9999999']
                : ['required', 'numeric', 'not_in:0', 'min:-9999999', 'max:9999999'],
            'unit_cost' => $isStockIn
                ? ['nullable', 'numeric', 'min:0', 'max:9999999999']
                : ['exclude'],
            'product_batch_id' => $isStockIn
                ? ['exclude']
                : ['nullable', 'integer'],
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
            'quantity.not_in' => 'The quantity must not be zero.',
        ];
    }
}
