<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePayeeRequest extends FormRequest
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
            'name' => 'required|string|max:191',
            'type' => 'required|in:STAFF,COMPANY,INDIVIDUAL,ORGANIZATION',
            'phone_number' => 'nullable|digits_between:7,15',
            'phone_number_2' => 'nullable|digits_between:7,15',
            'phone_number_3' => 'nullable|digits_between:7,15',
        ];
    }
}
