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
    public $code, $description;

    protected $messages = [
        'code.required' => 'El nombre de la promoción es requerido.',
    ];

    public function render()
    {
        $promotion_types = array(
            'CxP' => 'Cantidad de compra regala productos', 
            'CPxP' => 'Cantidad de productos regala productos', 
            'DxC' => 'Maximo descuento por compra',
            'PxQR' => 'Producto regalado por QR, en ventas de UDV'
        );
        $products = Product::all();
        return view('livewire.promotions.add-promotion', compact('products', 'promotion_types'));
    }

    public function save() {
        $this->validate([
            'code' => 'required|unique:promotions,code',
            'description' => 'required',
        ]);

        try {
          
            Promotion::create([
                'code' => $this->code,
                'description' => $this->description,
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
