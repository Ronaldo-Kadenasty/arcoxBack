<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Reporte de ventas</title>
    <style>
        .table td, th {
            padding: 0.5em 1em!important;
            text-align: left!important;
        }
        .table table {
            border: 3px solid black!important;
        }
        .table thead th {
            border-bottom: 2px solid black!important;
        }
        .table tfoot td {
            border-top: 2px solid black!important;
        }
        .table tbody td {
            border-top: 1px dashed black;
            border-right: 1px dashed black!important;
        }
        .table tbody tr:first-child td {
            border-top: 0!important;
        }
        .table tbody td:last-child {
            border-right: 0!important;
        }

    </style>
</head>
<body>
    <section>
        <table cellpadding="0" cellspacing="0" width="100%">
            <tr>
                <td colspan="2" style="text-align: center;">
                    <span style="font-size: 25px; font-weight: bold;">ARCOX</span>
                </td>
            </tr>
            <tr>
                <td width="100%" style="text-align: left; vertical-align: top; padding-top: 10px">
                    @if ($reportType == '0')
                        <span style="font-size: 16px;"><strong>Reportes de ventas del dia</strong></span>
                    @else
                        <span style="font-size: 16px;"><strong>Reportes de ventas por fechas</strong></span>
                    @endif
                    <br>
                    @if($reportType != '0')
                        <span style="font-size: 16px;"><strong>Fecha de consulta: {{ $formatFrom }} al {{ $formatTo }}</strong></span>
                    @else
                        <span style="font-size: 16px;"><strong>Fecha de consulta: {{ $today }}</strong></span>
                    @endif

                    @if($seller_name)
                        <br><span style="font-size: 16px;"><strong>Vendedor: {{ $seller_name }}</strong></span><br>
                    @endif
                </td>
            </tr>
            <tr>
                <td width="100%">
                    @php
                        $paidSales = $sales->where('status', 'paid');
                        $totalSalesAmount = $paidSales->sum('total');
                        $totalExpensesAmount = $bills->sum('total_expenses');
                    @endphp
                    <span style="font-size: 16px;">
                        <b>Ventas totales (Pagadas):</b>  ${{ number_format($totalSalesAmount, 2) }} <br> 
                        <b>Gastos totales:</b> ${{ number_format($totalExpensesAmount, 2) }} <br>
                        <b>Total:</b> ${{ number_format(($totalSalesAmount - $totalExpensesAmount), 2) }}
                    </span>
                </td>
            </tr>
        </table>

    </section>
    <section class="table" style="margin-top: 10px; font-size: 12px;">
        <table cellpadding="0" cellspacing="0" width="100%">
            <thead>
                <tr>
                    <th width="10%">FOLIO</th>
                    <th width="15%">ESTADO</th>
                    <th width="15%">IMPORTE</th>
                    <th width="10%">ARTS</th>
                    <th>VENDEDOR</th>
                    <th>FECHA</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sales as $sale)
                    @php
                        $rowStyle = $sale->status == 'cancelled' ? 'background-color: #f8d7da !important;' : ($sale->status == 'pending' ? 'background-color: #e2e3e5 !important;' : '');
                    @endphp
                    <tr>
                        <td align="center" style="{{ $rowStyle }}">{{ $sale->id }}</td>
                        <td align="center" style="{{ $rowStyle }}">
                            @if($sale->status == 'paid')
                                PAGADO
                            @elseif($sale->status == 'pending')
                                PENDIENTE
                            @elseif($sale->status == 'cancelled')
                                CANCELADO
                            @else
                                {{ strtoupper($sale->status) }}
                            @endif
                        </td>
                        <td align="center" style="{{ $rowStyle }}">${{ number_format($sale->total, 2) }}</td>
                        <td align="center" style="{{ $rowStyle }}">{{ $sale->items }}</td>
                        <td align="center" style="{{ $rowStyle }}">{{ $sale->seller->name ?? 'N/A' }}</td>
                        <td align="center" style="{{ $rowStyle }}">{{ Carbon\Carbon::parse($sale->created_at)->format('d-M-Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td style="text-align: center;" colspan="2">
                        <span><b>TOTALES (Solo Pagadas)</b></span>
                    </td>
                    <td style="text-align: center;">
                        <span><strong>${{ number_format($paidSales->sum('total'), 2) }}</strong></span>
                    </td>
                    <td style="text-align: center;">
                        <span><strong>{{ $paidSales->sum('items') }}</strong></span>
                    </td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>

        </table>
    </section>

    <section class="table" style="margin-top: 10px; font-size: 12px;">
        <table cellpadding="0" cellspacing="0" width="100%">
            <thead>
                <tr>
                    <th width="15%">FOLIO</th>
                    <th>UNIDAD</th>
                    <th>TOTAL DE GASTOS</th>
                    <th>FECHA</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bills as $bill)
                    <tr>
                        <td align="center">{{ $bill->id }}</td>
                        <td align="center">
                            @if ($bill->udv_id != null)
                                Gasto de UDV <b>{{ $bill->udv->name ?? 'N/A' }}</b>
                            @else
                                Gasto de almacen
                            @endif
                        </td>
                        <td align="center">${{ number_format($bill->total_expenses, 2) }}</td>
                        <td align="center">{{ Carbon\Carbon::parse($bill->created_at)->format('d-M-Y') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align: center;">No se encontraron gastos en este periodo</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2" style="text-align: center;">
                        <span><b>TOTALES</b></span>
                    </td>
                    <td style="text-align: center;">
                        <span><strong>${{ number_format($bills->sum('total_expenses'),2) }}</strong></span>
                    </td>
                    <td></td>
                </tr>
            </tfoot>

        </table>
    </section>
</body>
</html>