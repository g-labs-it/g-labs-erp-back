<?php

namespace App\Http\Requests\User;

use App\Constants\UserConstant;
use App\Http\Requests\BaseRequest;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for updating a user
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $userId = $this->route('userId');
        $tenantId = User::whereKey($userId)->value('tenant_id');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => [
                'required',
                'string',
                'digits:10',
                Rule::unique('users', 'phone')->ignore($userId),
            ],
            'address' => ['nullable', 'string'],
            'profile_picture' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
            'status' => [
                'required',
                'string',
                Rule::in([UserConstant::STATUS_APPROVED, UserConstant::STATUS_PENDING, UserConstant::STATUS_DELETED]),
            ],
            'role' => [
                'required',
                'string',
                Rule::in(UserConstant::assignableRoles($this->user(), $tenantId)),
                Rule::exists('roles', 'name'),
            ],
        ];
    }
}
