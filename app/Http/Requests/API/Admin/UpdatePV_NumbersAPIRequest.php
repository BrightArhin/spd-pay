<?php

namespace App\Http\Requests\API\Admin;

use App\Models\Admin\PV_Numbers;
use InfyOm\Generator\Request\APIRequest;

class UpdatePV_NumbersAPIRequest extends APIRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $rules = PV_Numbers::$rules;
        
        return $rules;
    }
}
