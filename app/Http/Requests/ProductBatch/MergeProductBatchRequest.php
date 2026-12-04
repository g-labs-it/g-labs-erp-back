<?php

namespace App\Http\Requests\ProductBatch;

use App\Constants\ProductBatchConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;

class MergeProductBatchRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for merging product batches
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'product_batch_ids' => ['required', 'array', 'min:2', 'max:' . ProductBatchConstant::MAX_MERGE],
            'product_batch_ids.*' => ['required', 'integer', 'distinct'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
