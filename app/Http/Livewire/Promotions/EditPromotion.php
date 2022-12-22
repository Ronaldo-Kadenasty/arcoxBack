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
    public $promotion_id, $product_id, $gift_product_id, $type_promotion;
    public $inputs = [], $i = 0;

    protected $messages = [
        'product_id.required' => 'El producto en promoción es requerido.',
    ];


    public function mount($promotion_id) {
        $this->promotion_id = $promotion_id;
    }

    public function render()
    {
        $this->type_promotion = Promotion::where('id',$this->promotion_id)->first()->name;
        $promotionDetails = PromotionDetail::with(['product', 'giftProduct'])->where('promotion_id',$this->promotion_id)->get();
        $products = Product::all();
        return view('livewire.promotions.edit-promotion', compact('promotionDetails', 'products'));
    }

    public function add($i)
    {
        $i = $i + 1;
        $this->i = $i;
        array_push($this->inputs ,$i);
    }

    public function remove($i)
    {
        unset($this->inputs[$i]);
    }



    public function save() { 
       
        $this->validate([
            'product_id' => 'required',
            'gift_product_id.*' => 'required',
        ]);

        DB::beginTransaction();
        try {
            $product = Product::where('name', $this->product_id)->first();
            $gift_product_id = Product::where('name', $this->gift_product_id)->first();

            PromotionDetail::create([
                'product_id' => $product->id,
                'status' => true,
                'promotion_id' => $this->promotion_id,
            ]);

            foreach ($this->concept as $key => $value) {
                ExpenseDetails::create([
                    'concept' => $this->concept[$key], 
                    'description' => $this->description[$key],
                    'amount' => $this->amount[$key],
                    'bill_id' => $bill->id,
                ]);
            }


            $this->dispatchBrowserEvent('success', 'Promoción agregada correctamente');
            $this->reset('product_id', 'gift_product_id');
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al guardar la promoción",
                'component' => 'app\Http\Livewire\Promotions\EditPromotion.php',
                'function' => "save",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al guardar la promoción");   
        }
        
    }

    public function changeStatus($product_id) {
        try {

            $promotionDetails = PromotionDetail::where('product_id',$product_id)->first();
            $promotionDetails->status = $promotionDetails->status == true ? false : true;
            $promotionDetails->update();
            
            $this->dispatchBrowserEvent('success', 'Promoción actualizada correctamente');
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al cambiar el estatus de la promoción",
                'component' => 'app\Http\Livewire\Promotions\EditPromotion.php',
                'function' => "changeStatus",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al cambiar el estatus de la promoción");   
        }
    }

    public function deletePromotion($product_id) {
        try {

            $promotionDetails = PromotionDetail::where('product_id',$product_id)->first();
            $promotionDetails->delete();
            
            $this->dispatchBrowserEvent('success', 'Promoción eliminada correctamente');
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al eliminar la promoción",
                'component' => 'app\Http\Livewire\Promotions\EditPromotion.php',
                'function' => "deletePromotion",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al eliminar la promoción");   
        }
       
    }

}
