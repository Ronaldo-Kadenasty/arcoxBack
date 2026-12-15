<?php

namespace App\Http\Livewire\Bills;

use App\Models\Bill;
use App\Models\ExpenseDetails;
use App\Models\Udv;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class AddBill extends Component
{
    public $concept = [], $description = [], $amount = [], $udv_id, $udv;
    public $inputs = [], $i = 1;

    public function mount($udv_id) {
        if ($udv_id !== 'almacen' && !Udv::where('id', $udv_id)->exists()) {
            abort(404);
        }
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

    public function remove($key)
    {
        if (isset($this->inputs[$key])) {
            $value = $this->inputs[$key];
            unset($this->inputs[$key]);
            unset($this->concept[$value], $this->description[$value], $this->amount[$value]);
        }
    }

    public function save() {
        if (empty($this->inputs)) {
            $this->dispatchBrowserEvent('warning', 'Agrega al menos un gasto antes de guardar');
            return;
        }

        $rules = [];
        foreach ($this->inputs as $value) {
            $rules["concept.{$value}"] = 'required|string|max:255';
            $rules["description.{$value}"] = 'required|string';
            $rules["amount.{$value}"] = 'required|numeric|gt:0';
        }
        $this->validate($rules);
        
        DB::beginTransaction();
        try {
          
            $udvId = $this->udv_id == 'almacen' ? null : $this->udv_id;
            $bill = Bill::create([
                'total_expenses' => 0,
                'udv_id' => $udvId,
            ]);

            foreach ($this->inputs as $value) {
                ExpenseDetails::create([
                    'concept' => $this->concept[$value], 
                    'description' => $this->description[$value],
                    'amount' => $this->amount[$value],
                    'bill_id' => $bill->id,
                ]);
            }

            $total_expenses = ExpenseDetails::where('bill_id', $bill->id)->sum('amount');
            $bill->total_expenses = $total_expenses;
            $bill->update();

            $this->inputs = [];
            $this->concept = [];
            $this->description = [];
            $this->amount = [];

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
