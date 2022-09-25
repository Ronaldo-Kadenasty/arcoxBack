<?php

namespace App\Http\Livewire\Promotions;

use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionDetail;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class AddPromotion extends Component
{
    public $name, $description, $activate_by_date, $from, $to;

    protected $messages = [
        'name.required' => 'El nombre de la promoción es requerido.',
        'activate_by_date.required' => 'La Promoción por fecha es requerido.',
        'from.required' => 'La fecha de Inicio de promoción es requerida.',
        'to.required' => 'La fecha de Fin de promoción es requerida.',
    ];

    public function render()
    {
        $products = Product::all();
        return view('livewire.promotions.add-promotion', compact('products'));
    }

    

    public function save() {
        $this->validate([
            'name' => 'required',
            'activate_by_date' => 'required',
        ]);

        if($this->activate_by_date) {
            $this->validate([
                'from' => 'required',
                'to' => 'required',
            ]);
        }


        try {
          
            Promotion::create([
                'name' => $this->name,
                'description' => $this->description,
                'activate_by_date' => $this->activate_by_date,
                'from' => $this->from,
                'to' => $this->to,
            ]);

            $this->dispatchBrowserEvent('success', 'Promoción creada correctamente');

            return redirect('promotions');

        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al crear una promoción",
                'component' => 'app\Http\Livewire\Promotions\AddPromotion.php',
                'function' => "save",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al crear una promoción");   
        }
        
    }

}
