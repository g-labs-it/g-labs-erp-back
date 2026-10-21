<?php

namespace App\Http\Requests\Tenant;

use App\Constants\TenantConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreTenantRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating a tenant
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', Rule::unique('tenants', 'email')],
            'phone' => ['required', 'array'],
            'phone.*' => ['string', 'max:20'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'city' => ['nullable', 'string'],
            'address' => ['nullable', 'string'],
            'subscription_plan' => ['required', 'string', Rule::in(TenantConstant::SUBSCRIPTION_PLANS)],
            'status' => ['required', 'string', Rule::in(TenantConstant::STATUSES)],
            'remarks' => ['nullable', 'string', 'max:1000'],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'email', Rule::unique('users', 'email')],
            'owner_phone' => ['required', 'string', 'digits:10', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ];
    }
}
