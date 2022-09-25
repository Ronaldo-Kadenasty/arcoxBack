<?php

namespace App\Http\Livewire\Bills;

use App\Models\Bill;
use App\Models\ExpenseDetails;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class AddBill extends Component
{
    public $concept, $description, $amount, $udv_id, $udv;
    public $inputs = [], $i = 1;

    // protected $messages = [
    //     'concept.required' => 'El nombre es requerido.',
    //     'description.required' => 'La descripción es requerida.',
    //     'amount.required' => 'El monto es requerido.',
    // ];

    public function mount($udv_id) {
        $this->udv_id = $udv_id;
    }   


    public function render()
    {
        return view('livewire.bills.add-bill');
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
            'concept.*' => 'required',
            'description.*' => 'required',
            'amount.*' => 'required',
        ]);
        
        DB::beginTransaction();
        try {
          
            $udvId = $this->udv_id == 'almacen' ? null : $this->udv_id;
            $bill = Bill::create([
                'total_expenses' => 0,
                'udv_id' => $udvId,
            ]);

            foreach ($this->concept as $key => $value) {
                ExpenseDetails::create([
                    'concept' => $this->concept[$key], 
                    'description' => $this->description[$key],
                    'amount' => $this->amount[$key],
                    'bill_id' => $bill->id,
                ]);
            }

            $total_expenses = ExpenseDetails::where('bill_id', $bill->id)->sum('amount');
            $bill->total_expenses = $total_expenses;
            $bill->update();

            $this->inputs = [];

            DB::commit();

            $this->dispatchBrowserEvent('success', 'Gasto creado correctamente'); 
            $route = 'udvs';
            if($this->udv_id == 'almacen') {
                $route = 'bills';
            }
            
            return redirect($route);

        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al crear un gasto",
                'component' => 'app\Http\Livewire\Bills\AddBill.php',
                'function' => "save",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al crear un gasto");   
        }
        
    }

}
