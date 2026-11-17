<?php

namespace App\Http\Requests\ProductionOrder;

use App\Constants\TenantSettingConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreProductionStepDoneRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for marking a production step done
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'done_quantity' => ['nullable', 'numeric', 'gt:0', 'max:9999999'],
            'done_date' => [
                'required',
                'date',
                'before_or_equal:' . now(TenantSettingConstant::DEFAULT_TIMEZONE)->toDateString(),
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
            'done_quantity.gt' => 'The quantity must be more than zero.',
            'done_date.before_or_equal' => 'The date can\'t be in the future.',
        ];
    }
}
