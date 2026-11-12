<?php

namespace App\Http\Requests\Purchase;

use App\Constants\PurchaseConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdatePurchaseStatusRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for moving a purchase to another status
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'integer', Rule::in(array_keys(PurchaseConstant::STATUSES))],
        ];
    }
}
