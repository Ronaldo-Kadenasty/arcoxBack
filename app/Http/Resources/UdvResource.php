<?php

namespace App\Http\Resources;

use App\Models\Setting;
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
        return [
            'id' => $this->id,
            'max_discount_for_products' => Setting::where('slug','descuento-sat')->first()->value,
            'name' => $this->name,
            'travel_route' => $this->travel_route,
            'car_registration_number' => $this->car_registration_number,
            'seller_id' => $this->seller_id,
            'products' => ProductResource::collection($this->products),
        ];
    }
}
