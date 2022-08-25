<?php

namespace App\Http\Livewire\Udvs;

use App\Models\Udv;
use App\Models\User;
use Livewire\Component;
use Throwable;

class AddUdv extends Component
{
    public $travel_route, $car_registration_number, $seller_id;
    
    public function render()
    {
        $users = User::with(['roles'])->whereHas('roles',function($query) {
            $query->where('name','Seller');
        })->get();
        return view('livewire.udvs.add-udv', compact('users'));
    }

    public function save() {
        try {
            $udv = new Udv;
            $udv->seller_id = $this->seller_id;
            $udv->travel_route = $this->travel_route;
            $udv->car_registration_number = $this->car_registration_number;
            $udv->save();
            
            return redirect('udvs');

        } catch (Throwable $th) {
            dd($th);
        }
        
    }
}
