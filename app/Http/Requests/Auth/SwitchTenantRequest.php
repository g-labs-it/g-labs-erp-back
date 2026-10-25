<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class SwitchTenantRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for switching the active tenant
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => ['nullable', 'integer', Rule::exists('tenants', 'id')->whereNull('deleted_at')],
        ];
    }
}
