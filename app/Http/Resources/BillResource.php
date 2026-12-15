<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class BillResource extends JsonResource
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
            'udv_id' => $this->udv_id,
            'total_expenses' => $this->total_expenses,
            'created_at' => $this->created_at,
            $this->mergeWhen($this->udv()->exists(), function () {
                return [
                    'udv' => $this->udv->name,
                ];
            }),
            'details' => ExpenseDetailResource::collection($this->details),
        ];
    }
}
