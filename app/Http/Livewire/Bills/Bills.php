<?php

namespace App\Http\Livewire\Bills;

use App\Models\Bill;
use App\Models\ExpenseDetails;
use App\Models\Udv;
use Livewire\Component;
use Livewire\WithPagination;

class Bills extends Component
{

    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $udv_id, $from, $to, $total_expenses = 0;
    public $expenseDetails = [], $reportType = 0;

    public function mount() {
        $this->reportType = '0';
        $this->expenseDetails = [];
    }

    public function updated() {
        $this->expenseDetails = [];
    }

    public function render()
    {
        $bills =  Bill::with('details')->where(function($query) {
            if($this->udv_id) {
                if ($this->udv_id == 'Almacen') {
                    $query->where('udv_id', NULL);
                } else {
                    $query->where('udv_id', $this->udv_id);
                }

            }
        })->where(function($query) {
            if($this->from && $this->to) {
                $query->whereBetween('created_at', [$this->from, $this->to]);
            }
        })->latest('id')->paginate(15);

        $udvs = Udv::all();

        $this->total_expenses = $bills ? $bills->sum('total_expenses') : 0;

        return view('livewire.bills.bills', compact('bills', 'udvs'));

    }

    public function viewDetails($bill_id) {
        $this->expenseDetails = ExpenseDetails::where('bill_id', $bill_id)->get();
    }

    public function resetFilters() {
        $this->reset('from', 'to', 'udv_id');
    }
}
