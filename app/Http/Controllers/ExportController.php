<?php

namespace App\Http\Controllers;

use App\Exports\SalesExport;
use App\Models\Bill;
use PDF;
use Carbon\Carbon;
use App\Models\Sale;
use App\Models\SaleDetail;
use Maatwebsite\Excel\Facades\Excel;

use Illuminate\Http\Request;

class ExportController extends Controller
{

    public function exportPDF($reportType, $from = null, $to = null) {
        $sales = [];
        $today = null;
        $formatFrom = null;
        $formatTo = null;

        if($reportType == '0') { // ventas del dia
            $from =  Carbon::parse(Carbon::now())->format('Y-m-d') . ' 00:00:00';
            $to =  Carbon::parse(Carbon::now())->format('Y-m-d') . ' 23:59:59';
            $today = Carbon::now()->format('d-M-Y');
        } else { // Ventas rango de fecha
            $from =  Carbon::parse($from)->format('Y-m-d') . ' 00:00:00';
            $to =  Carbon::parse($to)->format('Y-m-d') . ' 23:59:59';
            $formatFrom = Carbon::parse($from)->format('d-M-Y');
            $formatTo = Carbon::parse($to)->format('d-M-Y');
        }

        $sales =  Sale::where('status', 'paid')->whereBetween('created_at', [$from, $to])->get();
        $bills =  Bill::whereBetween('created_at', [$from, $to])->get();
      
        $pdf = PDF::loadView('pdfs.report', compact('sales', 'bills', 'reportType', 'from', 'to', 'today', 'formatFrom', 'formatTo'));

        return $pdf->stream();
    }

    public function exportExcel($reportType, $from = null, $to = null) {
        $reportName = 'Reporte de ventas_' . uniqid() . '.xlsx';
        return Excel::download(new SalesExport($from, $to, $reportType), $reportName);
    }
}
