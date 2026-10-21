<?php

namespace App\Http\Requests\User;

use App\Constants\UserConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StoreUserRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating a user
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $actor = $this->user();
        $tenantId = $actor->isPlatformStaff() ? $this->input('tenant_id') : $actor->tenant_id;

        return [
            'tenant_id' => ['nullable', 'integer', Rule::exists('tenants', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'digits:10', Rule::unique('users', 'phone')],
            'address' => ['nullable', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'status' => [
                'required',
                'string',
                Rule::in([UserConstant::STATUS_APPROVED, UserConstant::STATUS_PENDING, UserConstant::STATUS_DELETED]),
            ],
            'role' => [
                'required',
                'string',
                Rule::in(UserConstant::assignableRoles($actor, $tenantId)),
                Rule::exists('roles', 'name'),
            ],
        ];
    }
}
