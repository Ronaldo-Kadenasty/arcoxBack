<?php

namespace App\Http\Livewire\Udvs;

use App\Models\Udv;
use App\Models\User;
use Livewire\Component;
use Throwable;

class EditUdv extends Component
{
    public $travel_route, $car_registration_number, $seller_id, $udv;
    
    public function mount($udv_id) { 
        $this->udv = Udv::where('id', $udv_id)->first();
        $this->travel_route = $this->udv->travel_route;
        $this->car_registration_number = $this->udv->car_registration_number;
        $this->seller_id = $this->udv->seller_id;
    }

    public function render()
    {
        $users = User::with(['roles'])->whereHas('roles',function($query) {
            $query->where('name','Seller');
        })->get();
        return view('livewire.udvs.edit-udv', compact('users'));
    }

    public function update() {
        try {
            $this->udv->travel_route = $this->travel_route;
            $this->udv->car_registration_number = $this->car_registration_number;
            $this->udv->seller_id = $this->seller_id;
            $this->udv->update();
            
            return redirect('udvs');

        } catch (Throwable $th) {
            dd($th);
        }
        
    }
}
