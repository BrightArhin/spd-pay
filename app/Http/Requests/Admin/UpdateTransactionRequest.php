<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends FormRequest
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
            'payee_id' => 'required|integer|exists:payees,id',
            'amount' => 'required|numeric|min:0.01|max:9999999999999',
            'narration' => 'nullable|string|max:191',
            'v_date' => 'nullable|date',
            'account_type_id' => 'required|integer|exists:account_types,id',
            'account_sub_id' => 'nullable|integer|exists:account_subs,id',
        ];
    }
}
