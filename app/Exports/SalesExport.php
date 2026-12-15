<?php

namespace App\Exports;

use App\Models\Sale;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use Maatwebsite\Excel\Events\AfterSheet;

class SalesExport implements FromCollection, WithHeadings, WithCustomStartCell, WithTitle, WithStyles, WithColumnFormatting, WithEvents
{
    protected $from, $to, $reportType, $user_id;

    function __construct($from, $to, $reportType, $user_id = null) {
        $this->from = $from;
        $this->to = $to;
        $this->reportType = $reportType;
        $this->user_id = $user_id;
    }

    public function collection()
    {
        if($this->reportType == '0') { // ventas del dia
            $day = $this->from ? Carbon::parse($this->from)->format('Y-m-d') : Carbon::now()->format('Y-m-d');
            $from = $day . ' 00:00:00';
            $to = $day . ' 23:59:59';
        } else { // Ventas rango de fecha
            $from =  Carbon::parse($this->from)->format('Y-m-d') . ' 00:00:00';
            $to =  Carbon::parse($this->to)->format('Y-m-d') . ' 23:59:59';
        }

        $data = Sale::leftJoin('users as u', 'u.id', 'sales.seller_id')
            ->select('sales.id', 'sales.total', 'sales.items', 'u.name', 'sales.created_at')
            ->where('sales.status', 'paid')
            ->when($this->user_id, function ($query) {
                $query->where('sales.seller_id', $this->user_id);
            })
            ->whereBetween('sales.created_at', [$from, $to])
            ->orderBy('sales.created_at', 'asc')
            ->get();

        return $data;
    }

    public function headings() : array {
        return ["FOLIO", "IMPORTE", "ARTICULOS", "VENDEDOR", "FECHA"];
    }

    public function startCell(): string
    {
        return 'A2';
    }

    public function styles(Worksheet $sheet)
    {
        return [
            2 => ['font' => ['bold' => true]],
        ];
    }

    public function title(): string
    {
        return 'Reporte de Ventas';
    }


    public function columnFormats(): array
    {
        return [
            'E' => NumberFormat::FORMAT_DATE_DATETIME,
            'B' => NumberFormat::FORMAT_CURRENCY_USD_SIMPLE,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class    => function(AfterSheet $event) {

                $event->sheet->getDelegate()->getColumnDimension('B')->setWidth(20);
                $event->sheet->getDelegate()->getColumnDimension('C')->setWidth(15);
                $event->sheet->getDelegate()->getColumnDimension('D')->setWidth(40);
                $event->sheet->getDelegate()->getColumnDimension('E')->setWidth(30);

                $event->sheet->getDelegate()->getStyle('A2:A10000')
                ->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                $event->sheet->getDelegate()->getStyle('B2:B10000')
                ->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                $event->sheet->getDelegate()->getStyle('C2:C10000')
                ->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                $event->sheet->getDelegate()->getStyle('D2:D10000')
                ->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
                $event->sheet->getDelegate()->getStyle('E2:E10000')
                ->getAlignment()
                ->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT);
        
     
            },
        ];
    }
}
