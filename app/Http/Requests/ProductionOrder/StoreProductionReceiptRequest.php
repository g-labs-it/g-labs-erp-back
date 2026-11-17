<?php

namespace App\Http\Requests\ProductionOrder;

use App\Constants\TenantSettingConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreProductionReceiptRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for receiving finished products of a production order
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'received_date' => [
                'required',
                'date',
                'before_or_equal:' . now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString(),
            ],
            'reference' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:255'],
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
            'quantity.gt' => 'The quantity must be more than zero.',
            'received_date.before_or_equal' => 'The date can\'t be in the future.',
        ];
    }
}
