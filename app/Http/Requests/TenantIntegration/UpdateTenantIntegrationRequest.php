<?php

namespace App\Http\Requests\TenantIntegration;

use App\Constants\TenantIntegrationConstant;
use App\Http\Requests\BaseRequest;
use App\Models\TenantIntegration;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateTenantIntegrationRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for updating a tenant integration
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $tenantIntegrationId = $this->route('tenantIntegrationId');

        $provider = TenantIntegration::where('tenant_id', $this->user()->effectiveTenantId())
            ->whereKey($tenantIntegrationId)
            ->value('provider');
        $credentialFields = TenantIntegrationConstant::CREDENTIAL_FIELDS[$provider] ?? [];
        $settingFields = TenantIntegrationConstant::SETTING_FIELDS[$provider] ?? [];

        $rules = [
            'provider' => ['prohibited'],
            'credentials' => ['nullable', 'array:' . implode(',', $credentialFields)],
            'settings' => ['nullable', 'array:' . implode(',', $settingFields)],
            'is_active' => [
                'required',
                'boolean',
                Rule::in([TenantIntegrationConstant::ACTIVE, TenantIntegrationConstant::INACTIVE]),
            ],
        ];

        foreach ($credentialFields as $field) {
            $rules['credentials.' . $field] = ['nullable', 'string', 'max:1000'];
        }

        return array_merge($rules, TenantIntegrationConstant::settingRules($provider));
    }
}
