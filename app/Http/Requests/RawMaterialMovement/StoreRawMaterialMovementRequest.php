<?php

namespace App\Http\Requests\RawMaterialMovement;

use App\Constants\RawMaterialMovementConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreRawMaterialMovementRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for recording a manual raw material movement (stock in or adjustment)
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $isStockIn = (int)$this->input('type') === RawMaterialMovementConstant::TYPE_STOCK_IN;

        return [
            'raw_material_id' => ['required', 'integer'],
            'type' => ['required', 'integer', Rule::in(RawMaterialMovementConstant::MANUAL_TYPES)],
            'quantity' => $isStockIn
                ? ['required', 'numeric', 'gt:0', 'max:9999999']
                : ['required', 'numeric', 'not_in:0', 'min:-9999999', 'max:9999999'],
            'unit_cost' => $isStockIn
                ? ['nullable', 'numeric', 'min:0', 'max:9999999999']
                : ['exclude'],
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
