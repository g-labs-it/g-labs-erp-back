<?php

namespace App\Http\Requests\Order;

use App\Constants\OrderConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class PrintOrderLabelsRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for printing the courier labels of the selected orders
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'order_ids' => ['required', 'array', 'min:1', 'max:' . OrderConstant::LABELS_MAX_PER_PRINT],
            'order_ids.*' => ['required', 'integer', 'distinct'],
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
            'order_ids.required' => 'Select at least one order to print.',
            'order_ids.max' => 'Up to ' . OrderConstant::LABELS_MAX_PER_PRINT . ' orders can be printed at once.',
        ];
    }
}
