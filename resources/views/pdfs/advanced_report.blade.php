<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>ARCOX - {{ $title }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            color: #222;
            margin: 0;
            padding: 0;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #222;
            padding-bottom: 8px;
            margin-bottom: 12px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            letter-spacing: 1px;
        }
        .header h2 {
            margin: 4px 0 0;
            font-size: 14px;
            color: #444;
        }
        .meta {
            margin-bottom: 12px;
            font-size: 11px;
        }
        .meta span {
            margin-right: 16px;
        }
        .summary-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .summary-box td {
            border: 1px solid #ccc;
            background: #f8fafc;
            padding: 7px 10px;
            text-align: center;
        }
        .summary-label {
            display: block;
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 3px;
        }
        .summary-value {
            font-size: 13px;
            font-weight: bold;
            color: #111;
        }
        h3 {
            font-size: 12px;
            margin: 14px 0 6px;
            color: #1e293b;
            border-left: 3px solid #0d6efd;
            padding-left: 6px;
        }
        table.data {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        table.data th, table.data td {
            border: 1px solid #d1d5db;
            padding: 5px 7px;
            text-align: left;
        }
        table.data th {
            background: #f1f5f9;
            font-size: 10px;
            text-transform: uppercase;
            color: #475569;
        }
        table.data tr:nth-child(even) {
            background: #fafafa;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .text-danger { color: #b91c1c; }
        .text-success { color: #15803d; }
        .fw-bold { font-weight: bold; }
        .footer {
            margin-top: 12px;
            font-size: 9px;
            color: #666;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>ARCOX</h1>
        <h2>REPORTE: {{ strtoupper($title) }}</h2>
    </div>

    <div class="meta">
        <span><strong>Periodo:</strong> {{ \Carbon\Carbon::parse($dates['from_date'])->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($dates['to_date'])->format('d/m/Y') }}</span>
        <span><strong>Unidad:</strong> {{ $udvLabel }}</span>
        @if ($categoryLabel)
            <span><strong>Categoría:</strong> {{ $categoryLabel }}</span>
        @endif
        <span><strong>Generado:</strong> {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}</span>
    </div>

    {{-- 1. CORTE DE CAJA --}}
    @if ($report === 'cash_cut')
        @php $t = $data['totals']; @endphp
        <table class="summary-box">
            <tr>
                <td><span class="summary-label">Ventas Pagadas ({{ $t['paid_count'] }})</span><span class="summary-value text-success">${{ number_format($t['paid_total'], 2) }}</span></td>
                <td><span class="summary-label">Pendientes ({{ $t['pending_count'] }})</span><span class="summary-value">${{ number_format($t['pending_total'], 2) }}</span></td>
                <td><span class="summary-label">Canceladas ({{ $t['cancelled_count'] }})</span><span class="summary-value text-danger">${{ number_format($t['cancelled_total'], 2) }}</span></td>
                <td><span class="summary-label">Gastos Totales</span><span class="summary-value text-danger">-${{ number_format($t['expenses_total'], 2) }}</span></td>
                <td><span class="summary-label">Neto a Entregar</span><span class="summary-value">${{ number_format($t['net_to_deliver'], 2) }}</span></td>
            </tr>
        </table>

        <h3>Liquidación por Unidad de Venta</h3>
        <table class="data">
            <thead>
                <tr>
                    <th>UDV / Ruta</th>
                    <th>Vendedor</th>
                    <th class="text-right">Pagadas</th>
                    <th class="text-right">Pendientes</th>
                    <th class="text-right">Canceladas</th>
                    <th class="text-right">Gastos</th>
                    <th class="text-right">Neto a Entregar</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['rows'] as $row)
                    <tr>
                        <td><strong>{{ $row['udv_name'] }}</strong><br><small>{{ $row['travel_route'] }}</small></td>
                        <td>{{ $row['seller_name'] }}</td>
                        <td class="text-right">${{ number_format($row['paid_total'], 2) }} ({{ $row['paid_count'] }})</td>
                        <td class="text-right">${{ number_format($row['pending_total'], 2) }} ({{ $row['pending_count'] }})</td>
                        <td class="text-right text-danger">${{ number_format($row['cancelled_total'], 2) }} ({{ $row['cancelled_count'] }})</td>
                        <td class="text-right text-danger">
                            ${{ number_format($row['expenses_total'], 2) }}
                            @foreach ($row['expense_breakdown'] as $eb)
                                <br><small>{{ $eb['concept'] }}: ${{ number_format($eb['amount'], 2) }}</small>
                            @endforeach
                        </td>
                        <td class="text-right fw-bold">${{ number_format($row['net_to_deliver'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">Sin movimientos de UDVs en este periodo.</td></tr>
                @endforelse
                @if ($data['warehouse_expenses'] > 0)
                    <tr>
                        <td colspan="5"><strong>GASTOS DE ALMACÉN</strong></td>
                        <td class="text-right text-danger">${{ number_format($data['warehouse_expenses'], 2) }}</td>
                        <td class="text-right text-danger fw-bold">-${{ number_format($data['warehouse_expenses'], 2) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

    {{-- 2. UTILIDAD REAL --}}
    @elseif ($report === 'profit')
        @php $s = $data['summary']; @endphp
        <table class="summary-box">
            <tr>
                <td><span class="summary-label">Ingresos Netos</span><span class="summary-value">${{ number_format($s['net_revenue'], 2) }}</span></td>
                <td><span class="summary-label">Costo Mercancía</span><span class="summary-value">${{ number_format($s['cogs'], 2) }}</span></td>
                <td><span class="summary-label">Gastos + Mermas</span><span class="summary-value text-danger">-${{ number_format($s['expenses_total'] + $s['losses_cost'], 2) }}</span></td>
                <td><span class="summary-label">Utilidad Neta ({{ number_format($s['net_margin'], 1) }}%)</span><span class="summary-value {{ $s['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">${{ number_format($s['net_profit'], 2) }}</span></td>
            </tr>
        </table>

        <h3>Utilidad por UDV</h3>
        <table class="data">
            <thead>
                <tr>
                    <th>UDV</th>
                    <th class="text-right">Ventas</th>
                    <th class="text-right">Costo</th>
                    <th class="text-right">Gastos</th>
                    <th class="text-right">Utilidad Neta</th>
                    <th class="text-right">Margen</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['by_udv'] as $row)
                    <tr>
                        <td><strong>{{ $row['udv_name'] }}</strong></td>
                        <td class="text-right">${{ number_format($row['revenue'], 2) }}</td>
                        <td class="text-right">${{ number_format($row['cogs'], 2) }}</td>
                        <td class="text-right text-danger">${{ number_format($row['expenses'], 2) }}</td>
                        <td class="text-right fw-bold {{ $row['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">${{ number_format($row['net_profit'], 2) }}</td>
                        <td class="text-right">{{ number_format($row['margin'], 1) }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center">Sin ventas pagadas.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h3>Utilidad Bruta por Categoría</h3>
        <table class="data">
            <thead>
                <tr>
                    <th>Categoría</th>
                    <th class="text-right">Uds.</th>
                    <th class="text-right">Ingresos</th>
                    <th class="text-right">Costo</th>
                    <th class="text-right">Utilidad Bruta</th>
                    <th class="text-right">Margen</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['by_category'] as $row)
                    <tr>
                        <td><strong>{{ $row['category_name'] }}</strong></td>
                        <td class="text-right">{{ $row['units_sold'] }}</td>
                        <td class="text-right">${{ number_format($row['revenue'], 2) }}</td>
                        <td class="text-right">${{ number_format($row['cogs'], 2) }}</td>
                        <td class="text-right fw-bold">${{ number_format($row['profit'], 2) }}</td>
                        <td class="text-right">{{ number_format($row['margin'], 1) }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center">Sin datos.</td></tr>
                @endforelse
            </tbody>
        </table>

    {{-- 3. TOP PRODUCTOS --}}
    @elseif ($report === 'top_products')
        @php $s = $data['summary']; @endphp
        <table class="summary-box">
            <tr>
                <td><span class="summary-label">Productos con Venta</span><span class="summary-value">{{ $s['distinct_sold'] }}</span></td>
                <td><span class="summary-label">Alertas Stock Bajo (&le; {{ $lowStockThreshold }})</span><span class="summary-value text-danger">{{ $s['low_stock_count'] }}</span></td>
                <td><span class="summary-label">Sin Movimiento (con stock)</span><span class="summary-value">{{ $s['no_movement_count'] }}</span></td>
            </tr>
        </table>

        <h3>Top 25 Productos Más Vendidos</h3>
        <table class="data">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th class="text-right">Uds.</th>
                    <th class="text-right">Ingresos</th>
                    <th class="text-right">Utilidad Est.</th>
                    <th class="text-right">Stock</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['top_sold'] as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><strong>{{ $row['name'] }}</strong></td>
                        <td>{{ $row['category_name'] }}</td>
                        <td class="text-right">{{ $row['units_sold'] }}</td>
                        <td class="text-right">${{ number_format($row['revenue'], 2) }}</td>
                        <td class="text-right text-success">${{ number_format($row['profit'], 2) }}</td>
                        <td class="text-right">{{ $row['stock'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">Sin ventas en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h3>Alertas de Stock Bajo (&le; {{ $lowStockThreshold }})</h3>
        <table class="data">
            <thead>
                <tr>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th class="text-right">Stock</th>
                    <th class="text-right">Precio</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['low_stock'] as $row)
                    <tr>
                        <td><strong>{{ $row['name'] }}</strong></td>
                        <td>{{ $row['category_name'] }}</td>
                        <td class="text-right text-danger fw-bold">{{ $row['stock'] }}</td>
                        <td class="text-right">${{ number_format($row['price'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center">Sin alertas de stock bajo.</td></tr>
                @endforelse
            </tbody>
        </table>

    {{-- 4. DESCUENTOS Y REGALOS --}}
    @elseif ($report === 'discounts')
        @php $s = $data['summary']; @endphp
        <table class="summary-box">
            <tr>
                <td><span class="summary-label">Total Descuentos</span><span class="summary-value text-danger">${{ number_format($s['total_discounts'], 2) }} ({{ number_format($s['discount_pct'], 1) }}%)</span></td>
                <td><span class="summary-label">Desc. Prod. UDV</span><span class="summary-value">${{ number_format($s['disc_products'], 2) }}</span></td>
                <td><span class="summary-label">Desc. Compra</span><span class="summary-value">${{ number_format($s['disc_purchase'], 2) }}</span></td>
                <td><span class="summary-label">Regalos ($) / Pzas</span><span class="summary-value">${{ number_format($s['disc_gift'], 2) }} ({{ $s['gift_items'] }})</span></td>
            </tr>
        </table>

        <h3>Descuentos y Regalos por Vendedor / UDV</h3>
        <table class="data">
            <thead>
                <tr>
                    <th>Vendedor</th>
                    <th>UDV</th>
                    <th class="text-right">Venta Bruta</th>
                    <th class="text-right">Prod. UDV</th>
                    <th class="text-right">Compra</th>
                    <th class="text-right">Regalos ($)</th>
                    <th class="text-right">Pzas Regalo</th>
                    <th class="text-right">Total Desc.</th>
                    <th class="text-right">%</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['by_seller'] as $row)
                    <tr>
                        <td><strong>{{ $row['seller_name'] }}</strong></td>
                        <td>{{ $row['udv_name'] }}</td>
                        <td class="text-right">${{ number_format($row['gross_sales'], 2) }}</td>
                        <td class="text-right">${{ number_format($row['disc_products'], 2) }}</td>
                        <td class="text-right">${{ number_format($row['disc_purchase'], 2) }}</td>
                        <td class="text-right">${{ number_format($row['disc_gift'], 2) }}</td>
                        <td class="text-right">{{ $row['gift_items'] }}</td>
                        <td class="text-right text-danger fw-bold">${{ number_format($row['total_discounts'], 2) }}</td>
                        <td class="text-right">{{ number_format($row['discount_pct'], 1) }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center">Sin descuentos en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>

    {{-- 5. MERMAS --}}
    @elseif ($report === 'losses')
        @php $s = $data['summary']; @endphp
        <table class="summary-box">
            <tr>
                <td><span class="summary-label">Costo Perdido Total</span><span class="summary-value text-danger">${{ number_format($s['total_cost_lost'], 2) }}</span></td>
                <td><span class="summary-label">Mermas Almacén</span><span class="summary-value">${{ number_format($s['warehouse_cost'], 2) }}</span></td>
                <td><span class="summary-label">Mermas UDVs</span><span class="summary-value">${{ number_format($s['udv_cost'], 2) }}</span></td>
                <td><span class="summary-label">Unidades / Eventos</span><span class="summary-value">{{ $s['total_units'] }} uds. ({{ $s['events'] }})</span></td>
            </tr>
        </table>

        <h3>Detalle de Mermas</h3>
        <table class="data">
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Fecha</th>
                    <th>Producto</th>
                    <th>Ubicación</th>
                    <th class="text-right">Uds.</th>
                    <th class="text-right">Costo Unit.</th>
                    <th class="text-right">Costo Perdido</th>
                    <th>Concepto</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['rows'] as $row)
                    <tr>
                        <td>#{{ $row['id'] }}</td>
                        <td>{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y H:i') }}</td>
                        <td><strong>{{ $row['product_name'] }}</strong></td>
                        <td>{{ $row['location'] }}</td>
                        <td class="text-right">{{ $row['units'] }}</td>
                        <td class="text-right">${{ number_format($row['unit_cost'], 2) }}</td>
                        <td class="text-right text-danger fw-bold">${{ number_format($row['cost_lost'], 2) }}</td>
                        <td>{{ $row['concept'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center">Sin mermas registradas en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>

    {{-- 6. CARTERA DE CLIENTES --}}
    @elseif ($report === 'clients')
        @php $s = $data['summary']; @endphp
        <table class="summary-box">
            <tr>
                <td><span class="summary-label">Clientes Activos</span><span class="summary-value text-success">{{ $s['active_count'] }} / {{ $s['total_clients'] }}</span></td>
                <td><span class="summary-label">Inactivos (&gt; {{ $inactiveDays }} días)</span><span class="summary-value text-danger">{{ $s['inactive_count'] }}</span></td>
                <td><span class="summary-label">Facturación Activos</span><span class="summary-value">${{ number_format($s['active_revenue'], 2) }}</span></td>
                <td><span class="summary-label">Ticket Promedio</span><span class="summary-value">${{ number_format($s['avg_ticket'], 2) }}</span></td>
            </tr>
        </table>

        <h3>Clientes Activos en el Periodo</h3>
        <table class="data">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Cliente / Negocio</th>
                    <th>Teléfono</th>
                    <th class="text-right">Compras</th>
                    <th class="text-right">Total Comprado</th>
                    <th class="text-right">Ticket Promedio</th>
                    <th>Última Compra</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['active_clients'] as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td><strong>{{ $row['name'] }}</strong> ({{ $row['business'] }})</td>
                        <td>{{ $row['phone'] }}</td>
                        <td class="text-right">{{ $row['purchases_count'] }}</td>
                        <td class="text-right fw-bold">${{ number_format($row['total_spent'], 2) }}</td>
                        <td class="text-right">${{ number_format($row['avg_ticket'], 2) }}</td>
                        <td>{{ \Carbon\Carbon::parse($row['last_purchase'])->format('d/m/Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">Sin clientes activos en el periodo.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h3>Clientes Inactivos (&gt; {{ $inactiveDays }} días sin compra)</h3>
        <table class="data">
            <thead>
                <tr>
                    <th>Cliente / Negocio</th>
                    <th>Teléfono</th>
                    <th>Dirección</th>
                    <th class="text-right">Compras Hist.</th>
                    <th>Última Compra</th>
                    <th class="text-right">Días Inactivo</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['inactive_clients'] as $row)
                    <tr>
                        <td><strong>{{ $row['name'] }}</strong> ({{ $row['business'] }})</td>
                        <td>{{ $row['phone'] }}</td>
                        <td>{{ $row['address'] }}</td>
                        <td class="text-right">{{ $row['lifetime_purchases'] }}</td>
                        <td>{{ $row['last_purchase'] ? \Carbon\Carbon::parse($row['last_purchase'])->format('d/m/Y') : 'Nunca' }}</td>
                        <td class="text-right text-danger">{{ $row['days_inactive'] !== null ? $row['days_inactive'] . ' días' : 'Sin compras' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center">No hay clientes inactivos.</td></tr>
                @endforelse
            </tbody>
        </table>

    {{-- 7. GASTOS POR CONCEPTO --}}
    @elseif ($report === 'expenses_by_concept')
        @php $s = $data['summary']; @endphp
        <table class="summary-box">
            <tr>
                <td><span class="summary-label">Gasto Total</span><span class="summary-value text-danger">${{ number_format($s['total_amount'], 2) }}</span></td>
                <td><span class="summary-label">Conceptos</span><span class="summary-value">{{ $s['concepts_count'] }}</span></td>
                <td><span class="summary-label">Movimientos</span><span class="summary-value">{{ $s['items_count'] }}</span></td>
                <td><span class="summary-label">Mayor Rubro</span><span class="summary-value">{{ $s['top_concept'] }}</span></td>
            </tr>
        </table>

        <h3>Resumen por Concepto</h3>
        <table class="data">
            <thead>
                <tr>
                    <th>Concepto</th>
                    <th class="text-right">Movimientos</th>
                    <th class="text-right">Total</th>
                    <th class="text-right">%</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['by_concept'] as $row)
                    <tr>
                        <td><strong>{{ $row['concept'] }}</strong></td>
                        <td class="text-right">{{ $row['items_count'] }}</td>
                        <td class="text-right text-danger fw-bold">${{ number_format($row['total_amount'], 2) }}</td>
                        <td class="text-right">{{ number_format($row['pct'], 1) }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center">Sin gastos registrados.</td></tr>
                @endforelse
            </tbody>
        </table>

        <h3>Resumen por UDV / Almacén</h3>
        <table class="data">
            <thead>
                <tr>
                    <th>Unidad</th>
                    <th class="text-right">Folios</th>
                    <th class="text-right">Total</th>
                    <th class="text-right">%</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($data['by_location'] as $row)
                    <tr>
                        <td><strong>{{ $row['location'] }}</strong></td>
                        <td class="text-right">{{ $row['bills_count'] }}</td>
                        <td class="text-right text-danger fw-bold">${{ number_format($row['total_amount'], 2) }}</td>
                        <td class="text-right">{{ number_format($row['pct'], 1) }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center">Sin datos.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div class="footer">
        Distribuidora Arcox · Reporte generado automáticamente el {{ \Carbon\Carbon::now()->format('d/m/Y H:i') }}
    </div>
</body>
</html>
