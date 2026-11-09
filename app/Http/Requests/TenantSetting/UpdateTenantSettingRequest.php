<?php

namespace App\Http\Requests\TenantSetting;

use App\Constants\TenantSettingConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateTenantSettingRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for updating a tenant setting
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'currency' => ['required', 'string', Rule::in(TenantSettingConstant::CURRENCIES)],
            'timezone' => ['required', 'string', 'timezone:all'],
            'invoice_bank_details' => ['nullable', 'string', 'max:2000'],
            'invoice_terms' => ['nullable', 'string', 'max:2000'],
            'invoice_color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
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
            'invoice_color.regex' => 'Choose the invoice colour as a hex code, such as #75C7F0.',
        ];
    }
}
