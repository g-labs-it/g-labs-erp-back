<?php

namespace App\Http\Requests\WhatsappSetting;

use App\Constants\WhatsappSettingConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateWhatsappSettingRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for updating the WhatsApp settings
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'bot_mode' => ['required', 'integer', Rule::in(array_keys(WhatsappSettingConstant::BOT_MODES))],
            'instructions' => [
                'nullable',
                'string',
                'max:' . WhatsappSettingConstant::INSTRUCTIONS_MAX_LENGTH,
                Rule::requiredIf(fn() => (int)$this->input('bot_mode') !== WhatsappSettingConstant::BOT_MODE_OFF),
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
            'instructions.required' => 'Write the bot\'s rules before turning it on.',
        ];
    }
}
