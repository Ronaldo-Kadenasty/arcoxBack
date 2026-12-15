<?php

namespace App\Http\Livewire\Bills;

use App\Models\Bill;
use App\Models\ExpenseDetails;
use App\Models\Udv;
use Carbon\Carbon;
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

    public function updated($propertyName) {
        if (in_array($propertyName, ['udv_id', 'from', 'to'])) {
            $this->resetPage();
        }
        $this->expenseDetails = [];
    }

    public function render()
    {
        $billsQuery = Bill::with(['details', 'udv'])->where(function($query) {
            if($this->udv_id) {
                if (strtolower($this->udv_id) == 'almacen') {
                    $query->whereNull('udv_id');
                } else {
                    $query->where('udv_id', $this->udv_id);
                }
            }
        })->where(function($query) {
            if($this->from && $this->to) {
                $from = Carbon::parse($this->from)->format('Y-m-d') . ' 00:00:00';
                $to = Carbon::parse($this->to)->format('Y-m-d') . ' 23:59:59';
                $query->whereBetween('created_at', [$from, $to]);
            } elseif($this->from) {
                $query->whereDate('created_at', Carbon::parse($this->from)->format('Y-m-d'));
            }
        });

        $this->total_expenses = (clone $billsQuery)->sum('total_expenses');

        $bills = $billsQuery->latest('id')->paginate(15);

        $udvs = Udv::all();

        return view('livewire.bills.bills', compact('bills', 'udvs'));

    }

    public function viewDetails($bill_id) {
        $this->expenseDetails = ExpenseDetails::where('bill_id', $bill_id)->get();
    }

    public function resetFilters() {
        $this->reset('from', 'to', 'udv_id');
    }
}
