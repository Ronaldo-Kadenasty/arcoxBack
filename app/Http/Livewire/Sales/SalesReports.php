<?php

namespace App\Http\Livewire\Sales;

use App\Http\Livewire\Reports\AdvancedReports;
use App\Models\Bill;
use App\Models\Category;
use App\Models\ExpenseDetails;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\Setting;
use App\Models\Udv;
use App\Models\User;
use App\Services\AdvancedReportService;
use App\Support\Feature;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithPagination;

class SalesReports extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $user_id, $udv_id = '', $from, $to, $total_sales = 0, $total_items = 0, $reportType = '0', $total_expenses = 0;
    public $category_id = '', $low_stock_threshold = 10, $inactive_days = 30;
    public $expenseDetails;

    protected $queryString = ['user_id', 'udv_id', 'from', 'to', 'reportType'];

    public function getEnabledAdvancedReports(): array
    {
        $enabled = [];
        foreach (AdvancedReports::REPORT_TABS as $key => $meta) {
            if (Feature::enabled("reports.{$key}")) {
                $enabled[$key] = $meta;
            }
        }
        return $enabled;
    }

    public function isAdvancedReport(?string $type = null): bool
    {
        $type = $type ?? $this->reportType;
        return array_key_exists($type, $this->getEnabledAdvancedReports());
    }

    public function mount() {
        if ($this->reportType === null || $this->reportType === '') {
            $this->reportType = '0';
        }

        // Si viene un reporte avanzado por query string pero su feature flag está apagado, regresar a '0'
        if (!in_array($this->reportType, ['0', '1', '2'], true) && !$this->isAdvancedReport($this->reportType)) {
            $this->reportType = '0';
        }

        if (in_array($this->reportType, ['0', '2'], true) && !$this->from) {
            $this->from = Carbon::now()->format('Y-m-d');
        } elseif ($this->isAdvancedReport()) {
            if (!$this->from) {
                $this->from = Carbon::now()->subDays(13)->format('Y-m-d');
            }
            if (!$this->to) {
                $this->to = Carbon::now()->format('Y-m-d');
            }
        }
        $this->expenseDetails = [];
    }

    public function updated($propertyName) {
        if (in_array($propertyName, ['user_id', 'udv_id', 'reportType', 'from', 'to'])) {
            $this->resetPage();
            $this->resetPage('salesPage');
            $this->resetPage('billsPage');
        }
        if ($propertyName === 'reportType') {
            if (in_array($this->reportType, ['0', '2'], true) && !$this->from) {
                $this->from = Carbon::now()->format('Y-m-d');
            } elseif ($this->isAdvancedReport()) {
                if (!$this->from) {
                    $this->from = Carbon::now()->subDays(13)->format('Y-m-d');
                }
                if (!$this->to) {
                    $this->to = Carbon::now()->format('Y-m-d');
                }
            } elseif (!in_array($this->reportType, ['0', '1', '2'], true)) {
                $this->reportType = '0';
            }
        }
        $this->expenseDetails = [];
    }

    public function setQuickRange(string $range)
    {
        $today = Carbon::now()->format('Y-m-d');
        if ($range === 'today') {
            $this->from = $today;
            $this->to = $today;
        } elseif ($range === '7d') {
            $this->from = Carbon::now()->subDays(6)->format('Y-m-d');
            $this->to = $today;
        } elseif ($range === '14d') {
            $this->from = Carbon::now()->subDays(13)->format('Y-m-d');
            $this->to = $today;
        } elseif ($range === 'month') {
            $this->from = Carbon::now()->startOfMonth()->format('Y-m-d');
            $this->to = $today;
        }
    }

    public function render(AdvancedReportService $advancedService)
    {
        $enabledAdvancedReports = $this->getEnabledAdvancedReports();
        $isAdvanced = array_key_exists($this->reportType, $enabledAdvancedReports);

        if (!in_array($this->reportType, ['0', '1', '2'], true) && !$isAdvanced) {
            $this->reportType = '0';
            $isAdvanced = false;
        }

        $users = User::with(['roles'])->whereHas('roles',function($query) {
            $query->where('name','Seller');
        })->latest('id')->get();

        $udvs = $isAdvanced ? Udv::orderBy('name')->get() : collect();
        $categories = ($isAdvanced && $this->reportType === 'top_products') ? Category::orderBy('name')->get() : collect();

        if ($isAdvanced) {
            $advancedDates = $advancedService->normalizeDates($this->from, $this->to);
            $advancedData = [];

            switch ($this->reportType) {
                case 'cash_cut':
                    $advancedData = $advancedService->cashCut($advancedDates['from_dt'], $advancedDates['to_dt'], $this->udv_id ?: null);
                    break;
                case 'profit':
                    $advancedData = $advancedService->profit($advancedDates['from_dt'], $advancedDates['to_dt'], $this->udv_id ?: null);
                    break;
                case 'top_products':
                    $advancedData = $advancedService->topProducts(
                        $advancedDates['from_dt'],
                        $advancedDates['to_dt'],
                        $this->udv_id ?: null,
                        $this->category_id ?: null,
                        max(0, (int) $this->low_stock_threshold)
                    );
                    break;
                case 'discounts':
                    $advancedData = $advancedService->discounts($advancedDates['from_dt'], $advancedDates['to_dt'], $this->udv_id ?: null);
                    break;
                case 'losses':
                    $advancedData = $advancedService->losses($advancedDates['from_dt'], $advancedDates['to_dt'], $this->udv_id ?: null);
                    break;
                case 'clients':
                    $advancedData = $advancedService->clients(
                        $advancedDates['from_dt'],
                        $advancedDates['to_dt'],
                        $this->udv_id ?: null,
                        max(1, (int) $this->inactive_days)
                    );
                    break;
                case 'expenses_by_concept':
                    $advancedData = $advancedService->expensesByConcept($advancedDates['from_dt'], $advancedDates['to_dt'], $this->udv_id ?: null);
                    break;
            }

            return view('livewire.sales.sales-reports', [
                'users' => $users,
                'sales' => null,
                'bills' => null,
                'visits' => null,
                'enabledAdvancedReports' => $enabledAdvancedReports,
                'isAdvanced' => true,
                'udvs' => $udvs,
                'categories' => $categories,
                'advancedDates' => $advancedDates,
                'advancedData' => $advancedData,
            ]);
        }

        if($this->reportType == '0') { // ventas del dia (si hay de input usa ese, sino el de hoy)
            $day = $this->from ? Carbon::parse($this->from)->format('Y-m-d') : Carbon::now()->format('Y-m-d');
            $from = $day . ' 00:00:00';
            $to = $day . ' 23:59:59';
        } elseif($this->reportType == '2') { // visita a tienda (un dia)
            $day = $this->from ? Carbon::parse($this->from)->format('Y-m-d') : Carbon::now()->format('Y-m-d');
            $from = $day . ' 00:00:00';
            $to = $day . ' 23:59:59';
        } else { // Ventas rango de fecha
            $from = $this->from ? Carbon::parse($this->from)->format('Y-m-d') . ' 00:00:00' : null;
            $to = $this->to ? Carbon::parse($this->to)->format('Y-m-d') . ' 23:59:59' : null;
            if ($from && $to && $from > $to) {
                [$from, $to] = [$to, $from];
            }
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
            } elseif($from) {
                $query->where('created_at', '>=', $from);
            } elseif($to) {
                $query->where('created_at', '<=', $to);
            }
        });

        $billsQuery = Bill::with('udv')
            ->when($this->user_id, function ($query) {
                $query->whereHas('udv', function ($udvQuery) {
                    $udvQuery->where('seller_id', $this->user_id);
                });
            })
            ->where(function($query) use($from, $to) {
                if ($this->reportType == '2' && $from) {
                    $query->whereDate('created_at', Carbon::parse($from)->format('Y-m-d'));
                } elseif($from && $to) {
                    $query->whereBetween('created_at', [$from, $to]);
                } elseif($from) {
                    $query->where('created_at', '>=', $from);
                } elseif($to) {
                    $query->where('created_at', '<=', $to);
                }
            });

        // Sum directly from DB before pagination
        $rawTotalSales = (clone $salesQuery)->where('status', 'paid')->sum('total');
        if (Auth::check() && Auth::user()->hasRole('Fake Admin')) {
            $setting = Setting::where('slug', 'descuento-sat')->first();
            if ($setting) {
                $rawTotalSales = $rawTotalSales - (((float) $setting->value * $rawTotalSales) / 100);
            }
        }
        $this->total_sales = $rawTotalSales;
        $this->total_items = (clone $salesQuery)->where('status', 'paid')->sum('items');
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
             })->filter()->unique('id')->values();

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
             $sales = $salesQuery->orderBy('created_at', 'asc')->paginate(15, ['*'], 'salesPage');
             $bills = $billsQuery->orderBy('created_at', 'asc')->paginate(15, ['*'], 'billsPage');
        }

        return view('livewire.sales.sales-reports', [
            'users' => $users,
            'sales' => $sales,
            'bills' => $bills,
            'visits' => $visits,
            'enabledAdvancedReports' => $enabledAdvancedReports,
            'isAdvanced' => false,
            'udvs' => $udvs,
            'categories' => $categories,
            'advancedDates' => null,
            'advancedData' => [],
        ]);
    }

    public function viewDetailsBills($bill_id) {
        $this->expenseDetails = ExpenseDetails::where('bill_id', $bill_id)->get();
    }

    public function resetFilters() {
        $this->reset('from', 'to', 'user_id', 'udv_id', 'category_id', 'low_stock_threshold', 'inactive_days', 'reportType');
        $this->from = Carbon::now()->format('Y-m-d');
        $this->resetPage();
        $this->resetPage('salesPage');
        $this->resetPage('billsPage');
    }
}
