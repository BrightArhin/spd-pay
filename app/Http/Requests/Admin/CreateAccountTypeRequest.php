<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateAccountTypeRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150', Rule::unique('account_types', 'name')->ignore($this->recordId())],
            'subs' => 'nullable|string|max:2000',
            'subcategories' => 'nullable|string|max:2000',
        ];
    }
}
