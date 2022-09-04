<?php

namespace App\Http\Livewire\Losses;

use App\Models\Loss;
use App\Models\Product;
use App\Models\Udv;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class Losses extends Component
{
    public $product, $loss, $concept, $udv_id;

    protected $messages = [
        'loss.required' => 'El cantidad de merma es requerida.',
        'concept.required' => 'Los detalles son requeridos.',
    ];

    public function mount($product_id) {
        $this->product = Product::find($product_id); 
    }

    public function render()
    {
        $losses = Loss::with('udv')->where('product_id', $this->product->id)->latest('id')->paginate(15);
        $udvs = Udv::all();
        return view('livewire.losses.losses', compact('losses', 'udvs'));
    }

    public function save() {
        $this->validate([
            'loss' => 'required',
            'concept' => 'required',
        ]);
        
        DB::beginTransaction();
        try {

            if($this->product->stock < $this->loss) {
                $this->dispatchBrowserEvent('warning', 'No hay stock suficiente para cambiar las mermas');
                return;
            }

            $loss = new Loss;
            $loss->loss = $this->loss;
            $loss->concept = $this->concept;
            $loss->product_id = $this->product->id;
            $loss->udv_id = $this->udv_id;
            if($loss->save()) {
                $this->product->stock = $this->product->stock - $loss->loss;
                $this->product->update();
            }

            DB::commit();
            $this->reset('loss', 'concept', 'udv_id');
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
