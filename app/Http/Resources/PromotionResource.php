<?php

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionDetail;
use App\Models\PromotionProduct;
use App\Models\UdvProduct;
use Illuminate\Http\Resources\Json\JsonResource;

class PromotionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $product = $this->whenLoaded('product');
        $promotionProducts = $this->whenLoaded('promotionProducts');
        $promotion = $this->whenLoaded('promotion');
        return [
            'id' => $this->id,
            'status' => $this->status,
            'promotion' =>  new TypePromotionResource(Promotion::where('id', $this->promotion_id)->first()),
            'product' => new ProductResource(Product::where('id', $this->product_id)->first()),
            'amount' => $this->amount,
            'total_items' => $this->total_items,
            'gift_products' => GiftProductResource::collection($this->promotionProducts),
           

        ];
    }
}
