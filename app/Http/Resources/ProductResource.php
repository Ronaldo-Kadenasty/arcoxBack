<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $category = $this->whenLoaded('category');
        $udv = $this->whenLoaded('udv');
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'stock' => $this->stock,
            'barcode' => $this->barcode,
            'price' => $this->price,
            'image' => $this->image,
            $this->mergeWhen($this->category()->exists(), function() {
                return [
                    'category' => $this->category->name, 
                ];
            }),
            $this->mergeWhen($this->udv()->exists(), function() {
                return [
                    'udv' => $this->udv->name, 
                ];
            }),
        ];
    }
}
