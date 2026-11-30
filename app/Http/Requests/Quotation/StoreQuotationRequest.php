<?php

namespace App\Http\Requests\Quotation;

use App\Constants\CustomizationConstant;
use App\Constants\OrderConstant;
use App\Helpers\PhoneNumberHelper;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreQuotationRequest extends BaseRequest
{
    /**
     *
     * Summary: Anyone who can create or edit quotations may pick an existing customer, but adding a
     * new customer with the quotation also needs the create customer permission
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return !$this->filled('customer') || $this->user()->can('create customer');
    }

    /**
     *
     * Summary: Normalize a new customer's phone numbers before validation, as for customers
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('customer'))) {
            $this->merge([
                'customer' => array_merge($this->input('customer'), [
                    'phone' => PhoneNumberHelper::normalize($this->input('customer.phone')),
                    'phone_other' => PhoneNumberHelper::normalize($this->input('customer.phone_other')),
                ]),
            ]);
        }
    }

    /**
     *
     * Summary: Validation rules for creating a quotation
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'valid_until' => ['nullable', 'date'],
            'discount_type' => ['nullable', 'integer', Rule::in(array_keys(OrderConstant::DISCOUNT_TYPES))],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'quotation_items' => ['required', 'array', 'min:1', 'max:100'],
            'quotation_items.*.product_variant_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('product_variants', 'id')->where(
                    'tenant_id',
                    $this->user()->effectiveTenantId()
                ),
            ],
            'quotation_items.*.price_type' => [
                'required',
                'integer',
                Rule::in(array_keys(OrderConstant::PRICE_TYPES)),
            ],
            'quotation_items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'quotation_items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'quotation_items.*.discount_type' => [
                'nullable',
                'integer',
                Rule::in(array_keys(OrderConstant::DISCOUNT_TYPES)),
            ],
            'quotation_items.*.discount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'quotation_items.*.remarks' => ['nullable', 'string', 'max:1000'],
            'quotation_items.*.customizations' => ['nullable', 'array', 'max:' . CustomizationConstant::MAX_PER_ITEM],
            'quotation_items.*.customizations.*.customization_id' => ['required', 'integer'],
            'quotation_items.*.customizations.*.details' => ['nullable', 'string', 'max:255'],
            'quotation_items.*.customizations.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'customer_id' => [
                'exclude_with:customer',
                'required',
                'integer',
                Rule::exists('customers', 'id')
                    ->where('tenant_id', $this->user()->effectiveTenantId())
                    ->whereNull('deleted_at'),
            ],
            'customer' => ['nullable', 'array'],
            'customer.name' => ['required_with:customer', 'string', 'max:255'],
            'customer.phone' => [
                'required_with:customer',
                'regex:/^0\d{9}$/',
                Rule::unique('customers', 'phone')
                    ->where('tenant_id', $this->user()->effectiveTenantId())
                    ->whereNull('deleted_at'),
            ],
            'customer.phone_other' => ['nullable', 'regex:/^0\d{9}$/', 'different:customer.phone'],
            'customer.email' => ['nullable', 'email', 'max:255'],
            'customer.address' => ['nullable', 'string', 'max:1000'],
            'customer.city' => ['nullable', 'string', 'max:100'],
            'customer.remarks' => ['nullable', 'string', 'max:1000'],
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
            'quotation_items.required' => 'Add at least one item.',
            'quotation_items.*.product_variant_id.distinct' => 'This item is already on the quotation.',
            'quotation_items.*.quantity.gt' => 'The quantity must be more than zero.',
            'quotation_items.*.customizations.max' => 'A line can have at most ' . CustomizationConstant::MAX_PER_ITEM
                . ' customizations.',
            'quotation_items.*.customizations.*.customization_id.required' => 'Select a customization.',
            'customer_id.required' => 'Select or add a customer.',
            'customer.name.required_with' => 'The customer name is required.',
            'customer.phone.required_with' => 'The customer phone number is required.',
            'customer.phone.regex' => 'Enter a valid 10-digit phone number (e.g. 0771234567).',
            'customer.phone.unique' => 'A customer with this phone number already exists.',
            'customer.phone_other.regex' => 'Enter a valid 10-digit phone number (e.g. 0771234567).',
            'customer.phone_other.different' => 'The other phone number must be different from the main one.',
        ];
    }
}
