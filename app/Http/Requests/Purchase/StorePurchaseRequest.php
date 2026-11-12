<?php

namespace App\Http\Requests\Purchase;

use App\Constants\OrderConstant;
use App\Constants\PurchaseConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StorePurchaseRequest extends BaseRequest
{
    /**
     *
     * Summary: Anyone who can create purchases may save one as a draft or ordered, but saving it
     * as received (which adds stock) also needs the update purchase status permission
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return (int)$this->input('status') !== PurchaseConstant::STATUS_RECEIVED
            || $this->user()->can('update purchase status');
    }

    /**
     *
     * Summary: Validation rules for creating a purchase. A new purchase is saved as a draft,
     * ordered, or received at once (which adds its items to stock)
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('suppliers', 'id')
                    ->where('tenant_id', $this->user()->effectiveTenantId())
                    ->whereNull('deleted_at'),
            ],
            'status' => [
                'nullable',
                'integer',
                Rule::in([
                    PurchaseConstant::STATUS_DRAFT,
                    PurchaseConstant::STATUS_ORDERED,
                    PurchaseConstant::STATUS_RECEIVED,
                ]),
            ],
            'purchase_date' => ['required', 'date'],
            'supplier_reference' => ['nullable', 'string', 'max:100'],
            'discount_type' => ['nullable', 'integer', Rule::in(array_keys(OrderConstant::DISCOUNT_TYPES))],
            'discount_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'delivery_fee' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'purchase_items' => ['required', 'array', 'min:1', 'max:100'],
            'purchase_items.*.product_variant_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('product_variants', 'id')->where(
                    'tenant_id',
                    $this->user()->effectiveTenantId()
                ),
            ],
            'purchase_items.*.unit_cost' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'purchase_items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999'],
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
            'supplier_id.required' => 'Select a supplier.',
            'supplier_id.exists' => 'Select a supplier.',
            'purchase_items.required' => 'Add at least one item.',
            'purchase_items.*.product_variant_id.distinct' => 'This item is already on the purchase.',
            'purchase_items.*.quantity.gt' => 'The quantity must be more than zero.',
        ];
    }
}
