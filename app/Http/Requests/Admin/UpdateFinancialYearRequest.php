<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFinancialYearRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    /** Id of the record being edited (null when creating). */
    protected function recordId()
    {
        return collect(optional($this->route())->parameters())->first();
    }

    public function rules()
    {
        return [
            'start' => 'required|integer|between:2000,2100',
            'end' => ['required', 'integer', 'between:2000,2101', function ($attribute, $value, $fail) {
                $start = (int) $this->input('start');
                if ((int) $value !== $start && (int) $value !== $start + 1) {
                    $fail('The financial year must end in the same year it starts or the year after.');
                }
            }],
        ];
    }
}
