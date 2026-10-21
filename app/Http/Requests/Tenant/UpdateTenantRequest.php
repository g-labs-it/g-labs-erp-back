<?php

namespace App\Http\Requests\Tenant;

use App\Constants\TenantConstant;
use App\Constants\UserConstant;
use App\Http\Requests\BaseRequest;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateTenantRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for updating a tenant
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $tenantId = $this->route('tenantId');
        $ownerId = User::where('tenant_id', $tenantId)->where('role', UserConstant::OWNER)->value('id');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', Rule::unique('tenants', 'email')->ignore($tenantId)],
            'phone' => ['required', 'array'],
            'phone.*' => ['string', 'max:20'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
            'city' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
            'subscription_plan' => ['required', 'string', Rule::in(TenantConstant::SUBSCRIPTION_PLANS)],
            'status' => ['required', 'string', Rule::in(TenantConstant::STATUSES)],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', Rule::unique('users', 'email')->ignore($ownerId)],
            'owner_phone' => ['required', 'string', 'digits:10', Rule::unique('users', 'phone')->ignore($ownerId)],
            'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ];
    }
}
