<?php

namespace App\Http\Requests\Permission;

use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class StorePermissionRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for creating a permission
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('permissions', 'name')],
        ];
    }
}
