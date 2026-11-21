<?php

namespace App\Http\Requests\OrderAttachment;

use App\Constants\OrderAttachmentConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class StoreOrderAttachmentRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for uploading order attachment
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'files' => ['required', 'array', 'min:1', 'max:' . OrderAttachmentConstant::MAX_PER_UPLOAD],
            'files.*' => [
                'required',
                'file',
                'extensions:' . implode(',', OrderAttachmentConstant::EXTENSIONS),
                'max:' . OrderAttachmentConstant::MAX_SIZE_KB,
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
            'files.max' => 'Upload up to ' . OrderAttachmentConstant::MAX_PER_UPLOAD . ' files at a time.',
            'files.*.extensions' => 'Upload an image, PDF, AI, PSD, EPS, CDR, SVG or ZIP file.',
            'files.*.max' => 'Each file can be up to ' . (OrderAttachmentConstant::MAX_SIZE_KB / 1024) . ' MB.',
        ];
    }
}
