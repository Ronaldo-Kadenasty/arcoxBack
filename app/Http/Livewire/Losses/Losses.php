<?php

namespace App\Http\Livewire\Losses;

use App\Models\Loss;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class Losses extends Component
{
    public $product, $loss, $concept;

    protected $messages = [
        'loss.required' => 'El cantidad de merma es requerida.',
        'concept.required' => 'Los detalles son requeridos.',
    ];

    public function mount($product_id) {
        $this->product = Product::find($product_id); 
    }

    public function render()
    {
        $losses = Loss::where('product_id', $this->product->id)->latest('id')->paginate(15);
        return view('livewire.losses.losses', compact('losses'));
    }

    public function save() {
        $this->validate([
            'loss' => 'required',
            'concept' => 'required',
        ]);
        
        DB::beginTransaction();
        try {
            $loss = new Loss;
            $loss->loss = $this->loss;
            $loss->concept = $this->concept;
            $loss->product_id = $this->product->id;
            if($loss->save()) {
                $this->product->stock = $this->product->stock - $loss->loss;
                $this->product->update();
            }

            DB::commit();
            $this->reset('loss', 'concept');
            $this->dispatchBrowserEvent('success', 'Datos actualizados correctamente');

        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al agregar mermas",
                'component' => 'app\Http\Livewire\Losses\Losses.php',
                'function' => "save",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al agregar mermas");   
        }
        
    }
}
