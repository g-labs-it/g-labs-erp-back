<?php

namespace App\Http\Requests\PurchaseAttachment;

use App\Constants\PurchaseAttachmentConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StorePurchaseAttachmentRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for uploading purchase attachment
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:' . PurchaseAttachmentConstant::MAX_PER_PURCHASE],
            'files.*' => [
                'required',
                'file',
                'mimes:' . implode(',', PurchaseAttachmentConstant::MIMES),
                'max:' . PurchaseAttachmentConstant::MAX_SIZE_KB,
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
            'files.required' => 'Choose a file to upload.',
            'files.*.mimes' => 'Upload a JPG, PNG, WebP or PDF file.',
            'files.*.max' => 'Each file can be up to ' . (PurchaseAttachmentConstant::MAX_SIZE_KB / 1024) . ' MB.',
        ];
    }
}
