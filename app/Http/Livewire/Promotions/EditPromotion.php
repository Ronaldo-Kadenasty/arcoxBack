<?php

namespace App\Http\Livewire\Promotions;

use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionDetail;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class EditPromotion extends Component
{
    public $promotion_id, $product_id;
    public $inputs = [], $i = 1;

    protected $messages = [
        'product_id.required' => 'El producto es requerido.',
    ];


    public function mount($promotion_id) {
        $this->promotion_id = $promotion_id;
    }

    public function render()
    {
        $promotionDetails = PromotionDetail::with('product')->where('promotion_id',$this->promotion_id)->get();
        $products = Product::all();
        return view('livewire.promotions.edit-promotion', compact('promotionDetails', 'products'));
    }



    public function save() {
        $this->validate([
            'product_id' => 'required',
        ]);

        try {
            $product = Product::where('name', $this->product_id)->first();

            PromotionDetail::create([
                'product_id' => $product->id,
                'promotion_id' => $this->promotion_id,
            ]);

            $this->dispatchBrowserEvent('success', 'Producto agregado correctamente');
            $this->reset('product_id');
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al guardar los productos",
                'component' => 'app\Http\Livewire\Promotions\EditPromotion.php',
                'function' => "save",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al guardar los productos");   
        }
        
    }

    public function remove($product_id) {
        try {

            $promotionDetails = PromotionDetail::where('product_id',$product_id)->first();
            $promotionDetails->delete();
            
            $this->dispatchBrowserEvent('success', 'Producto eliminado correctamente');
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al eliminar un producto",
                'component' => 'app\Http\Livewire\Promotions\EditPromotion.php',
                'function' => "remove",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al eliminar el producto");   
        }
       
    }

}
