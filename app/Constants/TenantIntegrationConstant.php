<?php

namespace App\Constants;

use Illuminate\Validation\Rule;

class TenantIntegrationConstant
{
    const int ACTIVE = 1;
    const int INACTIVE = 0;

    const string PROVIDER_KOOMBIYO = 'KOOMBIYO';
    const string PROVIDER_FARDAR = 'FARDAR';
    const string PROVIDER_SMS_GATEWAY = 'SMS_GATEWAY';
    const string PROVIDER_WHATSAPP_CLOUD = 'WHATSAPP_CLOUD';
    const string PROVIDER_EMAIL_SMTP = 'EMAIL_SMTP';
    const string PROVIDER_ANTHROPIC = 'ANTHROPIC';

    const array PROVIDERS = [
        self::PROVIDER_KOOMBIYO,
        self::PROVIDER_FARDAR,
        self::PROVIDER_SMS_GATEWAY,
        self::PROVIDER_WHATSAPP_CLOUD,
        self::PROVIDER_EMAIL_SMTP,
        self::PROVIDER_ANTHROPIC,
    ];

    const array CREDENTIAL_FIELDS = [
        self::PROVIDER_KOOMBIYO => ['api_key'],
        self::PROVIDER_FARDAR => ['client_id', 'api_key'],
        self::PROVIDER_SMS_GATEWAY => ['username', 'password'],
        self::PROVIDER_WHATSAPP_CLOUD => ['access_token', 'app_secret', 'verify_token'],
        self::PROVIDER_EMAIL_SMTP => ['password'],
        self::PROVIDER_ANTHROPIC => ['api_key'],
    ];

    const array SETTING_FIELDS = [
        self::PROVIDER_KOOMBIYO => [],
        self::PROVIDER_FARDAR => ['first_kg_fee', 'additional_kg_fee'],
        self::PROVIDER_SMS_GATEWAY => ['sender_mask'],
        self::PROVIDER_WHATSAPP_CLOUD => ['phone_number_id', 'business_account_id'],
        self::PROVIDER_EMAIL_SMTP => ['host', 'port', 'encryption', 'username', 'from_address', 'from_name'],
        self::PROVIDER_ANTHROPIC => [],
    ];

    // Fardar Express charges for the first kg, then for each started kg after it. These are used
    // until the tenant sets its own rates on the integration.
    const float FARDAR_DEFAULT_FIRST_KG_FEE = 450;
    const float FARDAR_DEFAULT_ADDITIONAL_KG_FEE = 125;

    const string SMTP_ENCRYPTION_TLS = 'tls';
    const string SMTP_ENCRYPTION_SSL = 'ssl';
    const string SMTP_ENCRYPTION_NONE = 'none';

    const array SMTP_ENCRYPTIONS = [
        self::SMTP_ENCRYPTION_TLS,
        self::SMTP_ENCRYPTION_SSL,
        self::SMTP_ENCRYPTION_NONE,
    ];

    /**
     *
     * Summary: Validation rules for a provider's non-secret setting fields - fields without
     * a specific rule are optional short strings
     *
     * @param string|null $provider
     * @return array
     */
    public static function settingRules(string|null $provider): array
    {
        $rules = [];

        foreach (self::SETTING_FIELDS[$provider] ?? [] as $field) {
            $rules['settings.' . $field] = ['nullable', 'string', 'max:255'];
        }

        if ($provider === self::PROVIDER_FARDAR) {
            $rules['settings.first_kg_fee'] = ['nullable', 'numeric', 'min:0', 'max:100000'];
            $rules['settings.additional_kg_fee'] = ['nullable', 'numeric', 'min:0', 'max:100000'];
        }

        if ($provider === self::PROVIDER_EMAIL_SMTP) {
            $rules['settings'] = ['required', 'array:' . implode(',', self::SETTING_FIELDS[$provider])];
            $rules['settings.host'] = ['required', 'string', 'max:255'];
            $rules['settings.port'] = ['required', 'integer', 'between:1,65535'];
            $rules['settings.encryption'] = ['required', 'string', Rule::in(self::SMTP_ENCRYPTIONS)];
            $rules['settings.username'] = ['nullable', 'string', 'max:255'];
            $rules['settings.from_address'] = ['required', 'email', 'max:255'];
            $rules['settings.from_name'] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }
}
