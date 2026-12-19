<?php

namespace App\Http\Requests\WhatsappConversation;

use App\Constants\WhatsappConversationConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateWhatsappConversationStatusRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for taking over, giving back or closing a WhatsApp chat
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'integer', Rule::in(WhatsappConversationConstant::STAFF_STATUSES)],
        ];
    }
}
