<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateChequeRecievalRequest extends FormRequest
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
            'recipient_name' => 'nullable|string|max:191',
            'phone_number' => 'nullable|string|max:20',
            'receipt_number' => 'nullable|string|max:191',
            // Scanned receipt/cheque copy: images or PDF only (stored on the public disk).
            'file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }
}
