<?php

namespace App\Http\Livewire\Udvs;

use App\Models\Udv;
use App\Models\User;
use Livewire\Component;
use Throwable;

class EditUdv extends Component
{
    public $travel_route, $car_registration_number, $seller_id, $name, $udv;
    
    public function mount($udv_id) { 
        $this->udv = Udv::where('id', $udv_id)->first();
        if (!$this->udv) {
            abort(404);
        }
        $this->travel_route = $this->udv->travel_route;
        $this->car_registration_number = $this->udv->car_registration_number;
        $this->seller_id = $this->udv->seller_id;
        $this->name = $this->udv->name;
    }

    public function render()
    {
        $users = User::with(['roles'])->whereHas('roles',function($query) {
            $query->where('name','Seller');
        })->get();
        return view('livewire.udvs.edit-udv', compact('users'));
    }

    public function update() {
        $this->validate([
            'name' => 'required',
            'seller_id' => 'required',
            'travel_route' => 'required',
            'car_registration_number' => 'required',
        ]);

        try {
            $this->udv->name = $this->name;
            $this->udv->travel_route = $this->travel_route;
            $this->udv->car_registration_number = $this->car_registration_number;
            $this->udv->seller_id = $this->seller_id;
            $this->udv->update();
            
            return redirect('udvs');

        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al editar la Unidad de venta",
                'component' => 'app\Http\Livewire\Udvs\EditUdv.php',
                'function' => "update",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al editar la Unidad de venta");   
        }
        
    }
}
