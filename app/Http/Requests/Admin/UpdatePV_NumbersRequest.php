<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePV_NumbersRequest extends FormRequest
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
        // Only the last number is changed here. The format code is set by the Admin on the bank's
        // page, and the form shows it read-only (the browser does not send it).
        return [
            'increment' => 'required|integer|min:0|max:99999999',
        ];
    }
}
