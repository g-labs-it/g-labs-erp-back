<?php

namespace App\Http\Requests\Purchase;

use App\Constants\SupplierConstant;
use App\Models\Purchase;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class UpdatePurchaseRequest extends StorePurchaseRequest
{
    /**
     *
     * Summary: The status isn't changed by an update, so no extra permission is needed
     *
     * @return bool
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     *
     * Summary: A purchase being edited may keep its current supplier even if that supplier has since
     * become a manufacturing supplier; a new choice must be a raw material supplier
     *
     * @return Exists
     */
    protected function supplierRule(): Exists
    {
        $tenantId = $this->user()->effectiveTenantId();

        $currentSupplierId = Purchase::where('tenant_id', '=', $tenantId)
            ->whereKey($this->route('purchaseId'))
            ->value('supplier_id');

        return Rule::exists('suppliers', 'id')
            ->where('tenant_id', $tenantId)
            ->where(fn($query) => $query->where('type', SupplierConstant::TYPE_RAW_MATERIAL)
                ->orWhere('id', $currentSupplierId))
            ->whereNull('deleted_at');
    }

    /**
     *
     * Summary: Validation rules for updating a purchase. The status only changes through the
     * status endpoint, so it is dropped here
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $rules = array_merge(parent::rules(), [
            'purchase_items.*.id' => ['nullable', 'integer', 'distinct'],
        ]);

        unset($rules['status']);

        return $rules;
    }
}
