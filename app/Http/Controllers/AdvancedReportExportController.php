<?php

namespace App\Http\Controllers;

use App\Http\Livewire\Reports\AdvancedReports;
use App\Models\Category;
use App\Models\Udv;
use App\Services\AdvancedReportService;
use App\Support\Feature;
use Illuminate\Http\Request;
use PDF;

class AdvancedReportExportController extends Controller
{
    public function exportPdf(Request $request, string $report, AdvancedReportService $service)
    {
        if (!array_key_exists($report, AdvancedReports::REPORT_TABS) || !Feature::enabled("reports.{$report}")) {
            abort(404);
        }

        $dates = $service->normalizeDates($request->query('from'), $request->query('to'));
        $udvId = $request->query('udv_id') ?: null;
        $categoryId = $request->query('category_id') ?: null;
        $lowStockThreshold = max(0, (int) $request->query('low_stock_threshold', 10));
        $inactiveDays = max(1, (int) $request->query('inactive_days', 30));

        $udvLabel = 'Todas las unidades';
        if ($udvId) {
            if (strtolower((string) $udvId) === 'almacen') {
                $udvLabel = 'Almacén';
            } else {
                $udv = Udv::find($udvId);
                $udvLabel = $udv ? 'UDV ' . $udv->name : 'UDV #' . $udvId;
            }
        }

        $categoryLabel = null;
        if ($categoryId) {
            $cat = Category::find($categoryId);
            $categoryLabel = $cat ? $cat->name : null;
        }

        switch ($report) {
            case 'cash_cut':
                $data = $service->cashCut($dates['from_dt'], $dates['to_dt'], $udvId);
                break;
            case 'profit':
                $data = $service->profit($dates['from_dt'], $dates['to_dt'], $udvId);
                break;
            case 'top_products':
                $data = $service->topProducts($dates['from_dt'], $dates['to_dt'], $udvId, $categoryId, $lowStockThreshold);
                break;
            case 'discounts':
                $data = $service->discounts($dates['from_dt'], $dates['to_dt'], $udvId);
                break;
            case 'losses':
                $data = $service->losses($dates['from_dt'], $dates['to_dt'], $udvId);
                break;
            case 'clients':
                $data = $service->clients($dates['from_dt'], $dates['to_dt'], $udvId, $inactiveDays);
                break;
            case 'expenses_by_concept':
                $data = $service->expensesByConcept($dates['from_dt'], $dates['to_dt'], $udvId);
                break;
            default:
                abort(404);
        }

        $title = AdvancedReports::REPORT_TABS[$report]['label'];

        $pdf = PDF::loadView('pdfs.advanced_report', compact(
            'report',
            'title',
            'dates',
            'udvLabel',
            'categoryLabel',
            'lowStockThreshold',
            'inactiveDays',
            'data'
        ));

        $landscapeReports = ['cash_cut', 'discounts', 'losses', 'clients'];
        $pdf->setPaper('A4', in_array($report, $landscapeReports, true) ? 'landscape' : 'portrait');

        return $pdf->stream("Arcox_{$report}_{$dates['from_date']}_{$dates['to_date']}.pdf");
    }
}
