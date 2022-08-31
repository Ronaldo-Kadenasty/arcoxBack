<?php

namespace App\Http\Livewire\Udvs;

use App\Models\Udv;
use App\Models\User;
use Livewire\Component;
use Throwable;

class AddUdv extends Component
{
    public $travel_route, $car_registration_number, $seller_id, $name;
    
    public function render()
    {
        $users = User::with(['roles'])->whereHas('roles',function($query) {
            $query->where('name','Seller');
        })->get();
        return view('livewire.udvs.add-udv', compact('users'));
    }

    public function save() {
        $this->validate([
            'name' => 'required',
            'seller_id' => 'required',
            'travel_route' => 'required',
            'car_registration_number' => 'required',
        ]);

        try {
            $udv = new Udv;
            $udv->name = $this->name;
            $udv->seller_id = $this->seller_id;
            $udv->travel_route = $this->travel_route;
            $udv->car_registration_number = $this->car_registration_number;
            $udv->save();
            
            return redirect('udvs');

        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al crear la Unidad de venta",
                'component' => 'app\Http\Livewire\Udvs\AddUdv.php',
                'function' => "update",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al crear la Unidad de venta");  
        }
        
    }
}
