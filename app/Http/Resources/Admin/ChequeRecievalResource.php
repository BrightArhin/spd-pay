<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Resources\Json\JsonResource;

class ChequeRecievalResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'receipient_name' => $this->receipient_name,
            'phone_number' => $this->phone_number,
            'receipt_number' => $this->receipt_number,
            'transaction_id' => $this->transaction_id,
            'date_received' => $this->date_received,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
