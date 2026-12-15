<?php

namespace App\Http\Livewire\Udvs;

use App\Models\CargoDetail;
use App\Models\Udv;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

class CargoDetails extends Component
{
    use WithPagination;
    
    protected $paginationTheme = 'bootstrap';

    public $udv, $date, $is_general, $link;

    public function mount($udv_id) {
        if($udv_id == 'general') {
            $this->is_general = true;
            $this->link = 'products';
        } else {
            $this->udv = Udv::where('id', $udv_id)->first();
            $this->link = 'udvs';
        }
        
    }

    public function render()
    {
        $from = null; $to = null;
        if($this->date) {
            $from =  Carbon::parse($this->date)->format('Y-m-d') . ' 00:00:00';
            $to =  Carbon::parse($this->date)->format('Y-m-d') . ' 23:59:59';
        }

        if($this->is_general) {
            $cargoDetails = CargoDetail::with('product')->where('udv_id', null)->where(function($query) use($from, $to) {
                if($this->date) {
                    $query->whereBetween('created_at', [$from, $to]);
                }
            })->latest('id')->paginate(15);
        } else {
            $cargoDetails = CargoDetail::with('product')->where('udv_id', $this->udv->id)->where(function($query) use($from, $to) {
                if($this->date) {
                    $query->whereBetween('created_at', [$from, $to]);
                }
            })->latest('id')->paginate(15);
        }
    
        
        return view('livewire.udvs.cargo-details', compact('cargoDetails'));
    }

    public function updatedDate() {
        $this->resetPage();
    }

    public function resetFilters() {
        $this->reset('date');
        $this->resetPage();
    }
}
