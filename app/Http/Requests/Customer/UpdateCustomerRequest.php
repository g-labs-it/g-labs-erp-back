<?php

namespace App\Http\Requests\Customer;

use App\Constants\CustomerConstant;
use App\Helpers\PhoneNumberHelper;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends BaseRequest
{
    /**
     *
     * Summary: Normalize phone numbers before validation, so 077 123 4567, 771234567 and
     * +94771234567 are all stored (and checked for duplicates) as 0771234567
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => PhoneNumberHelper::normalize($this->input('phone')),
            'phone_other' => PhoneNumberHelper::normalize($this->input('phone_other')),
        ]);
    }

    /**
     *
     * Summary: Validation rules for updating a customer
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'regex:/^0\d{9}$/',
                Rule::unique('customers', 'phone')
                    ->where('tenant_id', $this->user()->effectiveTenantId())
                    ->whereNull('deleted_at')
                    ->ignore($this->route('customerId')),
            ],
            'phone_other' => ['nullable', 'regex:/^0\d{9}$/', 'different:phone'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['required', 'boolean', Rule::in([CustomerConstant::ACTIVE, CustomerConstant::INACTIVE])],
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
            'phone.regex' => 'Enter a valid 10-digit phone number (e.g. 0771234567).',
            'phone.unique' => 'A customer with this phone number already exists.',
            'phone_other.regex' => 'Enter a valid 10-digit phone number (e.g. 0771234567).',
            'phone_other.different' => 'The other phone number must be different from the main one.',
        ];
    }
}
