<?php

namespace App\Http\Livewire\Udvs;

use App\Models\Udv;
use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class Udvs extends Component
{
    use WithPagination;
    
    protected $paginationTheme = 'bootstrap';

    public $car_registration_number, $seller_id;

    public function updated($propertyName) {
        if (in_array($propertyName, ['seller_id', 'car_registration_number'])) {
            $this->resetPage();
        }
    }

    public function render()
    {
        $udvs = Udv::with('seller')->where( function($query) {
            if($this->seller_id) {
                $query->where('seller_id', $this->seller_id);
            }
        })->where( function($query) {
            if($this->car_registration_number) {
                $query->where('car_registration_number', 'LIKE', '%' . $this->car_registration_number . '%');
            }
        })->latest('id')->paginate(15);
        $users = User::with(['roles'])->whereHas('roles',function($query) {
            $query->where('name','Seller');
        })->get();
        return view('livewire.udvs.udvs', compact('udvs', 'users'));
    }

    public function resetFilters() {
        $this->reset('seller_id', 'car_registration_number');
        $this->resetPage();
    }
}
