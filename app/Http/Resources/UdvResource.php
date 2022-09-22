<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Resources\Json\JsonResource;

class UdvResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $products = $this->whenLoaded('products');
        $seller = $this->whenLoaded('seller');
        return [
            'id' => $this->id,
            'name' => $this->name,
            'travel_route' => $this->travel_route,
            'car_registration_number' => $this->car_registration_number,
            'seller' =>  new UserResource(User::where('id', $this->seller_id)->first()),
            'products' => ProductResource::collection($this->products),
        ];
    }
}
