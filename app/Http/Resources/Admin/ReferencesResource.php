<?php

namespace App\Http\Resources\Admin;

use Illuminate\Http\Resources\Json\JsonResource;

class ReferencesResource extends JsonResource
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
            'code' => $this->code,
            'bank_id' => $this->bank_id,
            'increment' => $this->increment,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
