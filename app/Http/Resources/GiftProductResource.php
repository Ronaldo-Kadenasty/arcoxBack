<?php

namespace App\Http\Resources;

use App\Models\UdvProduct;
use Illuminate\Http\Resources\Json\JsonResource;

class GiftProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            "product" =>  new ProductResource(UdvProduct::where('old_product_id', $this->product_id)->first()),
        ];
    }
}
