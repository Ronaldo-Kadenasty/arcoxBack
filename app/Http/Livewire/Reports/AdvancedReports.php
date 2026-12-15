<?php

namespace App\Http\Livewire\Reports;

use App\Models\Category;
use App\Models\Udv;
use App\Services\AdvancedReportService;
use App\Support\Feature;
use Carbon\Carbon;
use Livewire\Component;

class AdvancedReports extends Component
{
    public $tab = '';
    public $from;
    public $to;
    public $udv_id = '';
    public $category_id = '';
    public $low_stock_threshold = 10;
    public $inactive_days = 30;

    protected $queryString = [
        'tab' => ['except' => ''],
        'from' => ['except' => ''],
        'to' => ['except' => ''],
        'udv_id' => ['except' => ''],
    ];

    public const REPORT_TABS = [
        'cash_cut' => ['label' => 'Corte de Caja', 'icon' => 'fas fa-cash-register'],
        'profit' => ['label' => 'Utilidad Real', 'icon' => 'fas fa-chart-line'],
        'top_products' => ['label' => 'Top Productos', 'icon' => 'fas fa-boxes'],
        'discounts' => ['label' => 'Descuentos y Regalos', 'icon' => 'fas fa-tags'],
        'losses' => ['label' => 'Mermas', 'icon' => 'fas fa-exclamation-triangle'],
        'clients' => ['label' => 'Cartera Clientes', 'icon' => 'fas fa-store'],
        'expenses_by_concept' => ['label' => 'Gastos por Concepto', 'icon' => 'fas fa-file-invoice-dollar'],
    ];

    public function mount()
    {
        if (!Feature::anyReportEnabled()) {
            abort(404);
        }

        if (!$this->from) {
            $this->from = Carbon::now()->subDays(13)->format('Y-m-d');
        }
        if (!$this->to) {
            $this->to = Carbon::now()->format('Y-m-d');
        }

        $enabledTabs = $this->getEnabledTabs();
        if (!$this->tab || !array_key_exists($this->tab, $enabledTabs)) {
            $this->tab = array_key_first($enabledTabs);
        }
    }

    public function getEnabledTabs(): array
    {
        $enabled = [];
        foreach (self::REPORT_TABS as $key => $meta) {
            if (Feature::enabled("reports.{$key}")) {
                $enabled[$key] = $meta;
            }
        }
        return $enabled;
    }

    public function selectTab(string $tab)
    {
        if (Feature::enabled("reports.{$tab}") && array_key_exists($tab, self::REPORT_TABS)) {
            $this->tab = $tab;
        }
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

    public function resetFilters()
    {
        $this->from = Carbon::now()->subDays(13)->format('Y-m-d');
        $this->to = Carbon::now()->format('Y-m-d');
        $this->udv_id = '';
        $this->category_id = '';
        $this->low_stock_threshold = 10;
        $this->inactive_days = 30;
    }

    public function render(AdvancedReportService $service)
    {
        $enabledTabs = $this->getEnabledTabs();
        if (empty($enabledTabs)) {
            abort(404);
        }
        if (!array_key_exists($this->tab, $enabledTabs)) {
            $this->tab = array_key_first($enabledTabs);
        }

        $dates = $service->normalizeDates($this->from, $this->to);
        $udvs = Udv::orderBy('name')->get();
        $categories = Category::orderBy('name')->get();

        $data = [];
        switch ($this->tab) {
            case 'cash_cut':
                $data = $service->cashCut($dates['from_dt'], $dates['to_dt'], $this->udv_id ?: null);
                break;
            case 'profit':
                $data = $service->profit($dates['from_dt'], $dates['to_dt'], $this->udv_id ?: null);
                break;
            case 'top_products':
                $data = $service->topProducts(
                    $dates['from_dt'],
                    $dates['to_dt'],
                    $this->udv_id ?: null,
                    $this->category_id ?: null,
                    max(0, (int) $this->low_stock_threshold)
                );
                break;
            case 'discounts':
                $data = $service->discounts($dates['from_dt'], $dates['to_dt'], $this->udv_id ?: null);
                break;
            case 'losses':
                $data = $service->losses($dates['from_dt'], $dates['to_dt'], $this->udv_id ?: null);
                break;
            case 'clients':
                $data = $service->clients(
                    $dates['from_dt'],
                    $dates['to_dt'],
                    $this->udv_id ?: null,
                    max(1, (int) $this->inactive_days)
                );
                break;
            case 'expenses_by_concept':
                $data = $service->expensesByConcept($dates['from_dt'], $dates['to_dt'], $this->udv_id ?: null);
                break;
        }

        return view('livewire.reports.advanced-reports', [
            'enabledTabs' => $enabledTabs,
            'udvs' => $udvs,
            'categories' => $categories,
            'dates' => $dates,
            'data' => $data,
        ]);
    }
}
