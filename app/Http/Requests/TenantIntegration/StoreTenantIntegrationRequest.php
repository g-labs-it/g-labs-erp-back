<?php

namespace App\Http\Requests\TenantIntegration;

use App\Constants\TenantIntegrationConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreTenantIntegrationRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating a tenant integration
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $provider = $this->input('provider');
        $credentialFields = TenantIntegrationConstant::CREDENTIAL_FIELDS[$provider] ?? [];
        $settingFields = TenantIntegrationConstant::SETTING_FIELDS[$provider] ?? [];

        $rules = [
            'provider' => [
                'required',
                'string',
                Rule::in(TenantIntegrationConstant::PROVIDERS),
                Rule::unique('tenant_integrations', 'provider')
                    ->where('tenant_id', $this->user()->effectiveTenantId()),
            ],
            'credentials' => ['required', 'array:' . implode(',', $credentialFields)],
            'settings' => ['nullable', 'array:' . implode(',', $settingFields)],
            'is_active' => [
                'required',
                'boolean',
                Rule::in([TenantIntegrationConstant::ACTIVE, TenantIntegrationConstant::INACTIVE]),
            ],
        ];

        foreach ($credentialFields as $field) {
            $rules['credentials.' . $field] = ['required', 'string', 'max:1000'];
        }

        return array_merge($rules, TenantIntegrationConstant::settingRules($provider));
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
            'provider.unique' => 'This integration is already set up. Edit the existing one instead.',
        ];
    }
}
