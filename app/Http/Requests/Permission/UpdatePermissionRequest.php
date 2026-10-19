<?php

namespace App\Http\Requests\Permission;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdatePermissionRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for updating a permission
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        $permissionId = $this->route('permissionId');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('permissions', 'name')->ignore($permissionId),
            ],
        ];
    }
}
