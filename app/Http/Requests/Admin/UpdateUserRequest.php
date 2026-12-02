<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
        $id = $this->recordId();

        return [
            'name' => 'required|string|max:191',
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($id)],
            'password' => $id ? 'nullable|string|min:8' : 'required|string|min:8',
            'role_id' => 'required|integer|exists:roles,id',
        ];
    }
}
