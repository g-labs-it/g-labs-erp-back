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
        ];
    }
}
