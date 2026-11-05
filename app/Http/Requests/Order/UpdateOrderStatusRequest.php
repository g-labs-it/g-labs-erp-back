<?php

namespace App\Http\Requests\Order;

use App\Constants\OrderConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateOrderStatusRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for updating an order status
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'integer', Rule::in(array_keys(OrderConstant::STATUSES))],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
