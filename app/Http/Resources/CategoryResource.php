<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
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
            'name' => $this->name,
            'description' => $this->description,
            // 'products' => ProductResource::collection($this->products),
        ];
    }
}
