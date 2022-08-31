<?php

namespace App\Http\Livewire\Sales;

use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class SalesReports extends Component
{
    use WithPagination;
    
    protected $paginationTheme = 'bootstrap';

    public $user_id, $from, $to, $total_sales = 0, $total_items = 0, $reportType;
    public $saleDetails;

    public function mount() {
        $this->reportType = '0';
        $this->saleDetails = [];
    }

    public function updated() {
        $this->saleDetails = [];
    }

    public function render()
    {

        $users = User::with(['roles'])->whereHas('roles',function($query) {
            $query->where('name','Seller');
        })->where( function($query) {
            if($this->user_id) {
                $query->where('id', $this->user_id);
            }
        })->latest('id')->paginate(15);


        if($this->reportType == '0') { // ventas del dia
            $from =  Carbon::parse(Carbon::now())->format('Y-m-d') . ' 00:00:00';
            $to =  Carbon::parse(Carbon::now())->format('Y-m-d') . ' 23:59:59';
        } else { // Ventas rango de fecha
            $from =  Carbon::parse($this->from)->format('Y-m-d') . ' 00:00:00';
            $to =  Carbon::parse($this->to)->format('Y-m-d') . ' 23:59:59';
        }


        $sales =  Sale::with('client')->where('status', 'paid')->where(function($query) {
            if($this->user_id) {
                $query->where('seller_id', $this->user_id);
            }
        })->where(function($query) use($from, $to) {
            if($from && $to) {
                $query->whereBetween('created_at', [$from, $to]);
            }
        })->latest('id')->paginate(15);


        $this->total_sales = $sales ? $sales->sum('total') : 0;
        $this->total_items = $sales ? $sales->sum('items') : 0;
        
        return view('livewire.sales.sales-reports', compact('users', 'sales'));
    }

    public function viewDetails(Sale $sale) {
        $this->saleDetails = SaleDetail::with('product')->where('sale_id', $sale->id)->get();
    }

    public function resetFilters() {
        $this->reset('from', 'to', 'user_id', 'reportType');
    }
}
