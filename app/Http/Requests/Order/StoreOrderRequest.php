<?php

namespace App\Http\Requests\Order;

use App\Constants\CustomizationConstant;
use App\Constants\OrderConstant;
use App\Constants\OrderPaymentConstant;
use App\Helpers\PhoneNumberHelper;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends BaseRequest
{
    /**
     *
     * Summary: Anyone who can create or edit orders may pick an existing customer, but adding a
     * new customer with the order also needs the create customer permission
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return !$this->filled('customer') || $this->user()->can('create customer');
    }

    /**
     *
     * Summary: Normalize the recipient's and any new customer's phone numbers before validation,
     * as for customers
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'recipient_phone' => PhoneNumberHelper::normalize($this->input('recipient_phone')),
            'recipient_phone_other' => PhoneNumberHelper::normalize($this->input('recipient_phone_other')),
        ]);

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
     * Summary: Validation rules for creating an order
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'integer', Rule::in(OrderConstant::CREATE_STATUSES)],
            'recipient_name' => ['required', 'string', 'max:255'],
            'recipient_phone' => ['required', 'regex:/^0\d{9}$/'],
            'recipient_phone_other' => ['nullable', 'regex:/^0\d{9}$/', 'different:recipient_phone'],
            'delivery_method' => ['required', 'integer', Rule::in(array_keys(OrderConstant::DELIVERY_METHODS))],
            'delivery_address' => [
                'nullable',
                Rule::requiredIf(in_array(
                    (int)$this->input('delivery_method'),
                    OrderConstant::COURIER_DELIVERY_METHODS,
                    true
                )),
                'string',
                'max:1000',
            ],
            'city' => [
                'nullable',
                Rule::requiredIf(in_array(
                    (int)$this->input('delivery_method'),
                    OrderConstant::COURIER_DELIVERY_METHODS,
                    true
                )),
                'string',
                'max:255',
            ],
            'package_weight' => ['nullable', 'numeric', 'gt:0', 'max:1000'],
            'delivery_date' => ['nullable', 'date'],
            'payment_method' => ['required', 'integer', Rule::in(array_keys(OrderConstant::PAYMENT_METHODS))],
            'discount_type' => ['nullable', 'integer', Rule::in(array_keys(OrderConstant::DISCOUNT_TYPES))],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'delivery_fee' => [
                'nullable',
                Rule::requiredIf(in_array(
                    (int)$this->input('delivery_method'),
                    OrderConstant::COURIER_DELIVERY_METHODS,
                    true
                )),
                'numeric',
                'min:0',
                'max:9999999999',
            ],
            'paid_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'advance_payment_method' => [
                'nullable',
                Rule::requiredIf((float)$this->input('paid_amount') > 0),
                'integer',
                Rule::in(array_keys(OrderPaymentConstant::METHODS)),
            ],
            'advance_reference' => ['nullable', 'string', 'max:100'],
            'quotation_id' => ['nullable', 'integer'],
            'order_items' => ['required', 'array', 'min:1', 'max:100'],
            'order_items.*.product_variant_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('product_variants', 'id')->where(
                    'tenant_id',
                    $this->user()->effectiveTenantId()
                ),
            ],
            'order_items.*.price_type' => [
                'required',
                'integer',
                Rule::in(array_keys(OrderConstant::PRICE_TYPES)),
            ],
            'order_items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'order_items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'order_items.*.discount_type' => [
                'nullable',
                'integer',
                Rule::in(array_keys(OrderConstant::DISCOUNT_TYPES)),
            ],
            'order_items.*.discount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'order_items.*.remarks' => ['nullable', 'string', 'max:1000'],
            'order_items.*.customizations' => ['nullable', 'array', 'max:' . CustomizationConstant::MAX_PER_ITEM],
            'order_items.*.customizations.*.customization_id' => ['required', 'integer'],
            'order_items.*.customizations.*.details' => ['nullable', 'string', 'max:255'],
            'order_items.*.customizations.*.unit_price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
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
            'recipient_phone.regex' => 'Enter a valid 10-digit phone number (e.g. 0771234567).',
            'recipient_phone_other.regex' => 'Enter a valid 10-digit phone number (e.g. 0771234567).',
            'recipient_phone_other.different' => 'The other phone number must be different from the main one.',
            'delivery_address.required' => 'The delivery address is required for courier orders.',
            'city.required' => 'The city is required for courier orders.',
            'package_weight.gt' => 'The weight must be more than zero.',
            'delivery_fee.required' => 'Enter the delivery fee for courier orders.',
            'advance_payment_method.required' => 'Choose how the advance was paid.',
            'order_items.required' => 'Add at least one item.',
            'order_items.*.product_variant_id.distinct' => 'This item is already on the order.',
            'order_items.*.quantity.gt' => 'The quantity must be more than zero.',
            'order_items.*.customizations.max' => 'A line can have at most ' . CustomizationConstant::MAX_PER_ITEM
                . ' customizations.',
            'order_items.*.customizations.*.customization_id.required' => 'Select a customization.',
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
