<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateReceiptCodesRequest extends FormRequest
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
            'name' => 'required|string|max:150',
            'account_code' => ['required', 'string', 'max:50', Rule::unique('receipt_codes', 'account_code')->ignore($this->recordId())],
        ];
    }
}
