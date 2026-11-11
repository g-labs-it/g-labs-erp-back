<?php

namespace App\Http\Requests\Quotation;

use App\Constants\QuotationConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateQuotationStatusRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for changing a quotation's status
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'integer', Rule::in(QuotationConstant::MANUAL_STATUSES)],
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
            'status.in' => 'A quotation is marked converted by creating its order.',
        ];
    }
}
