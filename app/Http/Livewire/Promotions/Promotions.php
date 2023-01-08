<?php

namespace App\Http\Livewire\Promotions;

use App\Models\Promotion;
use App\Models\PromotionDetail;
use Livewire\Component;

class Promotions extends Component
{

    public $promotionDetails;

    public function mount() {
        $this->promotionDetails = [];
    }

    public function updated() {
        $this->promotionDetails = [];
    }

    public function render()
    {

        $promotions = Promotion::latest('id')->paginate(15);
        return view('livewire.promotions.promotions', compact('promotions'));
    }

    public function viewDetails($promotion_id) {
        $this->promotionDetails = PromotionDetail::with(['product', 'promotionProducts'])->where('promotion_id', $promotion_id)->get();
    }

    public function changeStatus($promotion_id) {
        $promotion = Promotion::find($promotion_id);
        $promotion->status = $promotion->status == false ? true : false;
        $promotion->update(); 
    }
}
