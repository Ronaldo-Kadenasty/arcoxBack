<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte de Visitas</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            margin: 0;
            padding: 0;
        }
        h2 { text-align: center; font-size: 16px; margin-bottom: 5px; }
        p { text-align: center; margin-top: 5px; margin-bottom: 20px; font-size: 13px; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
            font-weight: bold;
        }
        tr:nth-child(even) { background-color: #f9f9f9; }
    </style>
</head>
<body>
    <h2>ARCOX - REPORTE DE VISITAS DE TIENDAS</h2>
    <p>Fecha del reporte: <strong>{{ $today }}</strong></p>
    
    @if($seller_name)
        <p style="margin-top:-15px;">Vendedor: <strong>{{ $seller_name }}</strong></p>
    @elseif(request()->query('user_id'))
        <p style="margin-top:-15px;">Filtro Vendedor ID: <strong>{{ request()->query('user_id') }}</strong></p>
    @endif

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">No.</th>
                <th style="width: 20%;">Cliente / Negocio</th>
                <th style="width: 25%;">Nombre</th>
                <th style="width: 15%;">Email</th>
                <th style="width: 20%;">Dirección</th>
                <th style="width: 15%;">Teléfono</th>
            </tr>
        </thead>
        <tbody>
            @if(count($visits) > 0)
                @foreach($visits as $index => $visit)
                    <tr>
                        <td style="text-align: center;">{{ $index + 1 }}</td>
                        <td>{{ $visit->business ?? 'N/A' }}</td>
                        <td>{{ $visit->name }}</td>
                        <td>{{ $visit->email ?? 'N/A' }}</td>
                        <td>{{ $visit->address ?? 'N/A' }}</td>
                        <td>{{ $visit->phone ?? 'N/A' }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td colspan="6" style="text-align: center;">No se registraron visitas en la fecha seleccionada.</td>
                </tr>
            @endif
        </tbody>
    </table>
</body>
</html>
