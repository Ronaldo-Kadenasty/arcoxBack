<?php

namespace App\Http\Resources;

use App\Models\Udv;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $udv = $this->whenLoaded('udv');
        return [
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'phone' => $this->phone,
            'bussiness' => $this->bussiness,
            'email' => $this->email,
            'udv' =>  $this->hasrole('Seller') ? new UdvResource(Udv::where('seller_id', $this->id)->first()) : 'No aplica',
        ];
    }
}
