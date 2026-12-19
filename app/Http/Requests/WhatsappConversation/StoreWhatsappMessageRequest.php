<?php

namespace App\Http\Requests\WhatsappConversation;

use App\Constants\WhatsappMessageConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreWhatsappMessageRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating a Whatsapp message
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:' . WhatsappMessageConstant::MAX_BODY_LENGTH],
        ];
    }

    /**
     *
     * Summary: Trim the reply before validating it
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('body'))) {
            $this->merge(['body' => trim($this->input('body'))]);
        }
    }
}
