<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class SaleResource extends JsonResource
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
            'id' => $this->id,
            'sale_code' => $this->sale_code,
            'total' => $this->total,
            'items' => $this->items,
            'cash' => $this->cash,
            'change' => $this->change,
            'status' => $this->status,
            $this->mergeWhen($this->seller()->exists(), function() {
                return [
                    'seller' => $this->seller->name, 
                ];
            }),
            $this->mergeWhen($this->client()->exists(), function() {
                return [
                    'client' => $this->client->name, 
                ];
            }),
        ];
    }
}
