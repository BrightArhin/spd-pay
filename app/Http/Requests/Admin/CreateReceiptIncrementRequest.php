<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateReceiptIncrementRequest extends FormRequest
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
        return ['last_increment' => 'required|integer|min:0|max:99999999'];
    }
}
