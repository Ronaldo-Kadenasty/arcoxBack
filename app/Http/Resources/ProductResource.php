<?php

namespace App\Http\Resources;

use App\Models\Category;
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
            'old_product_id' => $this->old_product_id,
            'name' => $this->name,
            'description' => $this->description,
            'stock' => $this->stock,
            'barcode' => $this->barcode,
            'price' => $this->price,
            'pieces_per_package' => $this->pieces_per_package,
            'type' => $this->type,
            'piece_barcode' => $this->piece_barcode,
            'total_pieces' => $this->total_pieces,
            'image' => $this->image,
            'udv_id' => $this->udv_id,
            'category_id' => $this->category_id,
            'category' =>  new CategoryResource(Category::where('id', $this->category_id)->first()),
        ];
    }
}
