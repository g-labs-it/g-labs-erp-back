<?php

namespace App\Http\Requests\Report;

use App\Constants\ReportConstant;
use App\Http\Requests\BaseRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class ReportPeriodRequest extends BaseRequest
{
    /**
     *
     * Summary: Validation rules for the period a report covers
     *
     * @return array<string, ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'date_from' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }

    /**
     *
     * Summary: A report covers at most ReportConstant::MAX_RANGE_DAYS days
     *
     * @return array
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $days = Carbon::parse($this->input('date_from'))
                        ->diffInDays(Carbon::parse($this->input('date_to'))) + 1;

                if ($days > ReportConstant::MAX_RANGE_DAYS) {
                    $validator->errors()->add(
                        'date_to',
                        'A report can cover up to ' . ReportConstant::MAX_RANGE_DAYS . ' days.'
                    );
                }
            },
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
            'date_to.after_or_equal' => 'The end date can\'t be before the start date.',
        ];
    }
}
