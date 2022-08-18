<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Reporte de ventas</title>
    <style>
        .table td,
        th {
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

                </td>
            </tr>
        </table>

    </section>
    <section class="table" style="margin-top: 10px; font-size: 12px;">
        <table cellpadding="0" cellspacing="0" width="100%">
            <thead>
                <tr>
                    <th width="15%">FOLIO</th>
                    <th width="15%">IMPORTE</th>
                    <th width="15%">ARTICULOS</th>
                    <th>VENDEDOR</th>
                    <th>FECHA</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data as $item)
                    <tr>
                        <td align="center">{{ $item->id }}</td>
                        <td align="center">${{ number_format($item->total, 2) }}</td>
                        <td align="center">{{ $item->items }}</td>
                        <td align="center">{{ $item->seller->name }}</td>
                        <td align="center">{{ Carbon\Carbon::parse($item->created_at)->format('d-M-Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td style="text-align: center;">
                        <span><b>TOTALES</b></span>
                    </td>
                    <td colspan="1" style="text-align: center;">
                        <span><strong>${{ number_format($data->sum('total',2)) }}</strong></span>
                    </td>
                    <td style="text-align: center;">
                        <span><strong>{{ $data->sum('items') }}</strong></span>
                    </td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>

        </table>
    </section>
</body>
</html>