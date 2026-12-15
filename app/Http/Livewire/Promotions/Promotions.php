<?php

namespace App\Http\Livewire\Promotions;

use App\Models\Promotion;
use App\Models\PromotionDetail;
use Livewire\Component;
use Livewire\WithPagination;

class Promotions extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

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
        $this->promotionDetails = PromotionDetail::with(['product', 'promotionProducts.product', 'promotion'])->where('promotion_id', $promotion_id)->get();
    }
}
