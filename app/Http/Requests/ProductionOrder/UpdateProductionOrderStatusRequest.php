<?php

namespace App\Http\Requests\ProductionOrder;

use App\Constants\ProductionOrderConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateProductionOrderStatusRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for updating a production order status
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'integer', Rule::in(array_keys(ProductionOrderConstant::STATUSES))],
            'receive_remaining' => ['nullable', 'boolean'],
        ];
    }
}
