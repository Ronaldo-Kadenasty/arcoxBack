<?php

namespace App\Http\Livewire\Sales;

use App\Models\Bill;
use App\Models\ExpenseDetails;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

class SalesReports extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $user_id, $from, $to, $total_sales = 0, $total_items = 0, $reportType = '0', $total_expenses;
    public $expenseDetails;

    protected $queryString = ['user_id', 'from', 'to', 'reportType'];

    public function mount() {
        if (!$this->reportType) {
            $this->reportType = '0';
        }
        $this->expenseDetails = [];
    }

    public function updated($propertyName) {
        if (in_array($propertyName, ['user_id', 'reportType', 'from', 'to'])) {
            $this->resetPage();
        }
        $this->expenseDetails = [];
    }

    public function render()
    {

        $users = User::with(['roles'])->whereHas('roles',function($query) {
            $query->where('name','Seller');
        })->latest('id')->get();


        if($this->reportType == '0') { // ventas del dia (si hay de input usa ese, sino el de hoy)
            $from =  $this->from ? Carbon::parse($this->from)->format('Y-m-d') . ' 00:00:00' : Carbon::parse(Carbon::now())->format('Y-m-d') . ' 00:00:00';
            $to =  $this->from ? Carbon::parse($this->from)->format('Y-m-d') . ' 23:59:59' : Carbon::parse(Carbon::now())->format('Y-m-d') . ' 23:59:59';
        } else { // Ventas rango de fecha o visita a tienda
            $from =  Carbon::parse($this->from)->format('Y-m-d') . ' 00:00:00';
            $to =  Carbon::parse($this->to)->format('Y-m-d') . ' 23:59:59';
        }

        $salesQuery = Sale::with(['client', 'details.product'])->where(function($query) {
            if($this->user_id) {
                $query->where('seller_id', $this->user_id);
            }
        })->where(function($query) use($from, $to) {
            if ($this->reportType == '2' && $from) {
                $query->whereDate('created_at', Carbon::parse($from)->format('Y-m-d'));
            } elseif($from && $to) {
                $query->whereBetween('created_at', [$from, $to]);
            }
        });

        $billsQuery = Bill::with('udv')->where(function($query) use($from, $to) {
            if ($this->reportType == '2' && $from) {
                $query->whereDate('created_at', Carbon::parse($from)->format('Y-m-d'));
            } elseif($from && $to) {
                $query->whereBetween('created_at', [$from, $to]);
            }
        });

        // Sum directly from DB before pagination
        $this->total_sales = (clone $salesQuery)->where('status', 'paid')->sum('total');
        $this->total_items = (clone $salesQuery)->sum('items');
        $this->total_expenses = (clone $billsQuery)->sum('total_expenses');

        $sales = null;
        $bills = null;
        $visits = null;

        if ($this->reportType == '2') {
             // To sort by sale's created_at, we query Sales instead of Users, eager load the client, 
             // filter them for the day, sort ASC, and map to unique clients.
             $visitsSales = Sale::with('client')
                  ->where('status', 'paid')
                  ->whereDate('created_at', Carbon::parse($from)->format('Y-m-d'))
                  ->when($this->user_id, function ($query) {
                      $query->where('seller_id', $this->user_id);
                  })
                  ->orderBy('created_at', 'asc')
                  ->get();

             // Extract clients maintaining the sorted order and removing duplicates
             $visits = $visitsSales->map(function($sale) {
                  return $sale->client;
             })->filter()->unique('id');

             // We need to manually paginate the collection
             $currentPage = \Illuminate\Pagination\Paginator::resolveCurrentPage() ?: 1;
             $visits = new \Illuminate\Pagination\LengthAwarePaginator(
                  $visits->forPage($currentPage, 15),
                  $visits->count(),
                  15,
                  $currentPage,
                  ['path' => \Illuminate\Pagination\Paginator::resolveCurrentPath()]
             );

        } else {
             $sales = $salesQuery->orderBy('created_at', 'asc')->paginate(15);
             $bills = $billsQuery->orderBy('created_at', 'asc')->paginate(15);
        }

        return view('livewire.sales.sales-reports', compact('users', 'sales', 'bills', 'visits'));
    }

    public function viewDetailsBills($bill_id) {
        $this->expenseDetails = ExpenseDetails::where('bill_id', $bill_id)->get();
    }

    public function resetFilters() {
        $this->reset('from', 'to', 'user_id', 'reportType');
    }
}
