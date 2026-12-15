<?php

namespace App\Http\Livewire\Promotions;

use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionDetail;
use App\Models\PromotionProduct;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class EditPromotion extends Component
{
    public $promotion_id, $product_id, $gift_product_id, $type_promotion, $amount, $total_items, $discount_percentage;
    public $inputs = [], $i = 0;
    public $dxc, $cpxp, $cxp, $pxqr;
    protected $messages = [
        'product_id.required' => 'El producto en promoción es requerido.',
        'amount.required' => 'La cantidad de compra es requerida.',
        'total_items.required' => 'La cantidad de articulos es requerida.',
        'discount_percentage.required' => 'El máximo porcentage de descuento es requerido',
    ];


    public function mount($promotion_id) {
        $this->dxc = false;
        $this->cpxp = false;
        $this->cxp = false;
        $this->pxqr = false;
        $this->promotion_id = $promotion_id;
        $this->gift_product_id = null;

        $this->type_promotion = Promotion::where('id',$this->promotion_id)->first();
        if (!$this->type_promotion) {
            abort(404);
        }
        $this->gift_product_id = [];
        switch ($this->type_promotion->code) {
            case 'DxC':
                $this->dxc = true;
                $this->discount_percentage = $this->type_promotion->discount_percentage;
                break;
            case 'CPxP':
                $this->cpxp = true;
                break;
            case 'CxP':
                $this->cxp = true;
                break;
            case 'PxQR':
                $this->pxqr = true;
                break;
            default:
                # code...
                break;
        }
    }

    public function render()
    {
       
        $promotionDetails = PromotionDetail::with(['product'])->where('promotion_id',$this->promotion_id)->get();
        $products = Product::all();
        return view('livewire.promotions.edit-promotion', compact('promotionDetails', 'products'));
    }

    public function add($i)
    {
        if($this->pxqr && count($this->inputs) >= 1) {
            return $this->dispatchBrowserEvent('warning', 'Solo se puede regalar un producto en esta promoción');
        }
        $i = $i + 1;
        $this->i = $i;
        array_push($this->inputs ,$i);
    }

    public function remove($key)
    {
        if (isset($this->inputs[$key])) {
            $value = $this->inputs[$key];
            unset($this->inputs[$key]);
            if (is_array($this->gift_product_id)) {
                unset($this->gift_product_id[$value]);
            }
        }
    }



    public function save() { 
        if($this->cxp) {
            $this->validate([
                'amount' => 'required|numeric|gt:0',
            ]);
        }

        if($this->cpxp) {
            $this->validate([
                'total_items' => 'required|integer|min:1',
                'product_id' => 'required|exists:products,name',
            ]);
        }

        if($this->dxc) {
            $this->validate([
                'discount_percentage' => 'required|numeric|min:0|max:100',
            ]);
        }
       

        if(!$this->dxc) {
            if (empty($this->inputs)) {
                return $this->dispatchBrowserEvent('warning', 'Ingresa al menos un producto a regalar');
            }
            $giftRules = [];
            foreach ($this->inputs as $value) {
                $giftRules["gift_product_id.{$value}"] = 'required|exists:products,name';
            }
            $this->validate($giftRules);
        } 

        DB::beginTransaction();
        try {

            $msj = 'Promoción agregada correctamente';
            if(!$this->dxc) {
                $product = $this->cpxp ? Product::where('name', $this->product_id)->first() : null;
                $promotionDetail = PromotionDetail::create([
                    'status' => true,
                    'promotion_id' => $this->promotion_id,
                    'product_id' => $product ? $product->id : null,
                    'amount' => $this->cxp ? $this->amount : null,
                    'total_items' => $this->cpxp ? (int) $this->total_items : null,
                ]);

                foreach ($this->inputs as $value) {
                    $gift_product = Product::where('name', $this->gift_product_id[$value])->first();
                    if (!$gift_product) {
                        continue;
                    }
                    PromotionProduct::create([
                        'promotion_detail_id' => $promotionDetail->id,
                        'product_id' => $gift_product->id,
                    ]);
                }

            } else {
                $promotion = Promotion::where('code', 'DxC')->first();
                $promotion->discount_percentage = $this->discount_percentage;
                $promotion->update();
                $msj = 'Porcentage de descuento actualizado';
            }
            DB::commit();
            $this->dispatchBrowserEvent('success', $msj);
            $this->reset('product_id', 'amount', 'total_items', 'i', 'inputs');
            $this->gift_product_id = [];
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al guardar la promoción",
                'component' => 'app\Http\Livewire\Promotions\EditPromotion.php',
                'function' => "save",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al guardar la promoción");   
        }
        
    }

    public function changeStatus($promotion_detail_id) {
        try {
            $promotionDetails = PromotionDetail::where('id',$promotion_detail_id)->first();
            if (!$promotionDetails) {
                $this->dispatchBrowserEvent('warning', 'Promoción no encontrada');
                return;
            }
            $promotionDetails->status = !$promotionDetails->status;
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

    public function deletePromotion($promotion_detail_id) {
        if (!auth()->user()->can('Eliminar promociones')) {
            $this->dispatchBrowserEvent('error', 'No tienes permiso para eliminar promociones');
            return;
        }
        try {
            $promotionDetails = PromotionDetail::where('id',$promotion_detail_id)->first();
            if (!$promotionDetails) {
                $this->dispatchBrowserEvent('warning', 'Promoción no encontrada');
                return;
            }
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
