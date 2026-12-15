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
            $fromInput = request()->query('from');
            $from = $fromInput ? Carbon::parse($fromInput)->format('Y-m-d') . ' 00:00:00' : Carbon::parse(Carbon::now())->format('Y-m-d') . ' 00:00:00';
            $to = $fromInput ? Carbon::parse($fromInput)->format('Y-m-d') . ' 23:59:59' : Carbon::parse(Carbon::now())->format('Y-m-d') . ' 23:59:59';
            $today = $fromInput ? Carbon::parse($fromInput)->format('d-M-Y') : Carbon::now()->format('d-M-Y');
        } else { // Ventas rango de fecha
            $from =  Carbon::parse($from)->format('Y-m-d') . ' 00:00:00';
            $to =  Carbon::parse($to)->format('Y-m-d') . ' 23:59:59';
            $formatFrom = Carbon::parse($from)->format('d-M-Y');
            $formatTo = Carbon::parse($to)->format('d-M-Y');
        }

        $user_id = request()->query('user_id');

        $seller = $user_id ? \App\Models\User::find($user_id) : null;
        $seller_name = $seller ? $seller->name : null;

        $sales =  Sale::with(['seller'])
            ->where(function($query) use ($user_id) {
                if ($user_id) {
                    $query->where('seller_id', $user_id);
                }
            })
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at', 'asc')
            ->get();
            
        $bills = Bill::with('udv')
            ->when($user_id, function ($query) use ($user_id) {
                $query->whereHas('udv', function ($udvQuery) use ($user_id) {
                    $udvQuery->where('seller_id', $user_id);
                });
            })
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at', 'asc')
            ->get();
      
        $pdf = PDF::loadView('pdfs.report', compact('sales', 'bills', 'reportType', 'from', 'to', 'today', 'formatFrom', 'formatTo', 'seller_name'));

        return $pdf->stream();
    }

    public function exportTicketPDF($reportType, $from = null, $to = null) {
        $sales = [];
        $today = null;
        $formatFrom = null;
        $formatTo = null;

        $fromInput = $from ?? request()->query('from');
        $toInput = $to ?? request()->query('to');

        if($reportType == '0') { // ventas del dia
            $from = $fromInput ? Carbon::parse($fromInput)->format('Y-m-d') . ' 00:00:00' : Carbon::parse(Carbon::now())->format('Y-m-d') . ' 00:00:00';
            $to = $fromInput ? Carbon::parse($fromInput)->format('Y-m-d') . ' 23:59:59' : Carbon::parse(Carbon::now())->format('Y-m-d') . ' 23:59:59';
            $today = $fromInput ? Carbon::parse($fromInput)->format('d-M-Y') : Carbon::now()->format('d-M-Y');
        } else { // Ventas rango de fecha
            $from =  Carbon::parse($fromInput)->format('Y-m-d') . ' 00:00:00';
            $to =  Carbon::parse($toInput)->format('Y-m-d') . ' 23:59:59';
            $formatFrom = Carbon::parse($from)->format('d-M-Y');
            $formatTo = Carbon::parse($to)->format('d-M-Y');
        }

        $user_id = request()->query('user_id');

        $seller = $user_id ? \App\Models\User::find($user_id) : null;
        $seller_name = $seller ? $seller->name : null;

        $sales =  Sale::with(['client', 'details.product', 'seller'])
            ->where(function($query) use ($user_id) {
                if ($user_id) {
                    $query->where('seller_id', $user_id);
                }
            })
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at', 'asc')
            ->get();

        $bills = Bill::with('udv')
            ->when($user_id, function ($query) use ($user_id) {
                $query->whereHas('udv', function ($udvQuery) use ($user_id) {
                    $udvQuery->where('seller_id', $user_id);
                });
            })
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at', 'asc')
            ->get();
            
        $pdf = PDF::loadView('pdfs.ticket_report', compact('sales', 'bills', 'reportType', 'from', 'to', 'today', 'formatFrom', 'formatTo', 'seller_name'));
        
        // 80mm equals approx 226.77 pt width. Height is long/auto.
        // $pdf->setPaper([0, 0, 226.77, 1000]); 
         $pdf->setPaper('A4'); 

        return $pdf->stream();
    }

    public function exportVisitsPDF($reportType, $from = null) {
        $fromInput = $from ?? request()->query('from');
        $fromParsed = $fromInput ? Carbon::parse($fromInput)->format('Y-m-d') : Carbon::now()->format('Y-m-d');
        
        $today = Carbon::parse($fromParsed)->format('d/m/Y');
        $user_id = request()->query('user_id');

        $visitsSales = \App\Models\Sale::with('client')
            ->where('status', 'paid')
            ->whereDate('created_at', $fromParsed)
            ->when($user_id, function ($query) use ($user_id) {
                $query->where('seller_id', $user_id);
            })
            ->orderBy('created_at', 'asc')
            ->get();

        // Extract clients maintaining the sorted order and removing duplicates
        $visits = $visitsSales->map(function($sale) {
            return $sale->client;
        })->filter()->unique('id')->values();
            
        $seller = $user_id ? \App\Models\User::find($user_id) : null;
        $seller_name = $seller ? $seller->name : null;

        $pdf = PDF::loadView('pdfs.visits_report', compact('visits', 'today', 'seller_name'));
        
        // Horizontal (Landscape) since it's a wide table A4 size
        $pdf->setPaper('A4', 'landscape'); 

        return $pdf->stream('Visitas_Reporte_Arcox_'.$today.'.pdf');
    }

    public function exportExcel($reportType, $from = null, $to = null) {
        $fromInput = $from ?? request()->query('from');
        $toInput = $to ?? request()->query('to');
        $user_id = request()->query('user_id');
        $reportName = 'Reporte de ventas_' . uniqid() . '.xlsx';
        return Excel::download(new SalesExport($fromInput, $toInput, $reportType, $user_id), $reportName);
    }
}
