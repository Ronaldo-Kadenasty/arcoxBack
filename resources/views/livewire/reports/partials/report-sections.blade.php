        {{-- =================================================================
             1. CORTE DE CAJA / LIQUIDACIÓN POR UDV
             ================================================================= --}}
        @if ($tab === 'cash_cut')
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Ventas Pagadas</small>
                            <h4 class="mb-0 mt-1 text-success">${{ number_format($data['totals']['paid_total'], 2) }}</h4>
                            <small class="text-muted">{{ $data['totals']['paid_count'] }} ventas</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Gastos del Periodo</small>
                            <h4 class="mb-0 mt-1 text-danger">-${{ number_format($data['totals']['expenses_total'], 2) }}</h4>
                            <small class="text-muted">Incluye almacén si aplica</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Neto a Entregar</small>
                            <h4 class="mb-0 mt-1 text-primary">${{ number_format($data['totals']['net_to_deliver'], 2) }}</h4>
                            <small class="text-muted">Pagadas - Gastos</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Pendientes / Canceladas</small>
                            <h5 class="mb-0 mt-1">
                                <span class="badge bg-secondary">{{ $data['totals']['pending_count'] }} pend. (${{ number_format($data['totals']['pending_total'], 2) }})</span>
                            </h5>
                            <small class="text-danger">{{ $data['totals']['cancelled_count'] }} canceladas (${{ number_format($data['totals']['cancelled_total'], 2) }})</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <h6>Liquidación por Unidad de Venta ({{ $dates['from_date'] }} al {{ $dates['to_date'] }})</h6>
                <table class="table table-striped text-nowrap align-middle">
                    <thead>
                        <tr>
                            <th>UDV / Ruta</th>
                            <th>Vendedor</th>
                            <th>Pagadas</th>
                            <th>Pendientes</th>
                            <th>Canceladas</th>
                            <th>Gastos (Desglose)</th>
                            <th>Neto a Entregar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['rows'] as $row)
                            <tr>
                                <td>
                                    <b>{{ $row['udv_name'] }}</b><br>
                                    <small class="text-muted">{{ $row['travel_route'] }}</small>
                                </td>
                                <td>{{ $row['seller_name'] }}</td>
                                <td>
                                    <b class="text-success">${{ number_format($row['paid_total'], 2) }}</b>
                                    <small class="text-muted">({{ $row['paid_count'] }})</small>
                                </td>
                                <td>${{ number_format($row['pending_total'], 2) }} <small class="text-muted">({{ $row['pending_count'] }})</small></td>
                                <td class="text-danger">${{ number_format($row['cancelled_total'], 2) }} <small>({{ $row['cancelled_count'] }})</small></td>
                                <td>
                                    <b class="text-danger">${{ number_format($row['expenses_total'], 2) }}</b>
                                    @if (!empty($row['expense_breakdown']))
                                        <div style="font-size: 0.8em;" class="text-muted">
                                            @foreach ($row['expense_breakdown'] as $eb)
                                                <span class="me-2">{{ $eb['concept'] }}: ${{ number_format($eb['amount'], 2) }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td><b class="text-primary">${{ number_format($row['net_to_deliver'], 2) }}</b></td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center">No hay movimientos de UDVs en este periodo.</td></tr>
                        @endforelse
                        @if ($data['warehouse_expenses'] > 0)
                            <tr class="table-warning">
                                <td colspan="5"><b>GASTOS DE ALMACÉN</b></td>
                                <td>
                                    <b class="text-danger">${{ number_format($data['warehouse_expenses'], 2) }}</b>
                                    @if (!empty($data['warehouse_breakdown']))
                                        <div style="font-size: 0.8em;">
                                            @foreach ($data['warehouse_breakdown'] as $wb)
                                                <span class="me-2">{{ $wb['concept'] }}: ${{ number_format($wb['amount'], 2) }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td><b class="text-danger">-${{ number_format($data['warehouse_expenses'], 2) }}</b></td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

        {{-- =================================================================
             2. UTILIDAD REAL Y MARGEN DE GANANCIA
             ================================================================= --}}
        @elseif ($tab === 'profit')
            @php $s = $data['summary']; @endphp
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Ingresos Netos (Pagadas)</small>
                            <h4 class="mb-0 mt-1">${{ number_format($s['net_revenue'], 2) }}</h4>
                            <small class="text-muted">{{ $s['sales_count'] }} ventas · {{ $s['units_sold'] }} uds.</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Costo Mercancía (COGS)</small>
                            <h4 class="mb-0 mt-1 text-secondary">${{ number_format($s['cogs'], 2) }}</h4>
                            <small class="text-muted">Utilidad bruta: ${{ number_format($s['gross_profit'], 2) }} ({{ number_format($s['gross_margin'], 1) }}%)</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Gastos + Mermas</small>
                            <h4 class="mb-0 mt-1 text-danger">-${{ number_format($s['expenses_total'] + $s['losses_cost'], 2) }}</h4>
                            <small class="text-muted">Gastos: ${{ number_format($s['expenses_total'], 2) }} · Mermas: ${{ number_format($s['losses_cost'], 2) }}</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Utilidad Neta Real</small>
                            <h4 class="mb-0 mt-1 {{ $s['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                ${{ number_format($s['net_profit'], 2) }}
                            </h4>
                            <small class="text-muted">Margen neto: <b>{{ number_format($s['net_margin'], 1) }}%</b></small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-lg-6">
                    <div class="table-responsive">
                        <h6>Utilidad por UDV</h6>
                        <table class="table table-striped text-nowrap">
                            <thead>
                                <tr>
                                    <th>UDV</th>
                                    <th>Ventas</th>
                                    <th>Costo</th>
                                    <th>Gastos</th>
                                    <th>Utilidad Neta</th>
                                    <th>Margen</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data['by_udv'] as $row)
                                    <tr>
                                        <td><b>{{ $row['udv_name'] }}</b></td>
                                        <td>${{ number_format($row['revenue'], 2) }}</td>
                                        <td>${{ number_format($row['cogs'], 2) }}</td>
                                        <td class="text-danger">${{ number_format($row['expenses'], 2) }}</td>
                                        <td class="{{ $row['net_profit'] >= 0 ? 'text-success fw-bold' : 'text-danger fw-bold' }}">
                                            ${{ number_format($row['net_profit'], 2) }}
                                        </td>
                                        <td>{{ number_format($row['margin'], 1) }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center">Sin ventas pagadas en el periodo.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12 col-lg-6">
                    <div class="table-responsive">
                        <h6>Utilidad Bruta por Categoría</h6>
                        <table class="table table-striped text-nowrap">
                            <thead>
                                <tr>
                                    <th>Categoría</th>
                                    <th>Uds.</th>
                                    <th>Ingresos</th>
                                    <th>Costo</th>
                                    <th>Utilidad Bruta</th>
                                    <th>Margen</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data['by_category'] as $row)
                                    <tr>
                                        <td><b>{{ $row['category_name'] }}</b></td>
                                        <td>{{ $row['units_sold'] }}</td>
                                        <td>${{ number_format($row['revenue'], 2) }}</td>
                                        <td>${{ number_format($row['cogs'], 2) }}</td>
                                        <td class="{{ $row['profit'] >= 0 ? 'text-success fw-bold' : 'text-danger fw-bold' }}">
                                            ${{ number_format($row['profit'], 2) }}
                                        </td>
                                        <td>{{ number_format($row['margin'], 1) }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="text-center">Sin datos en el periodo.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        {{-- =================================================================
             3. TOP PRODUCTOS Y ROTACIÓN DE INVENTARIO
             ================================================================= --}}
        @elseif ($tab === 'top_products')
            @php $s = $data['summary']; @endphp
            <div class="row g-3 mb-3">
                <div class="col-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Productos con Ventas</small>
                            <h4 class="mb-0 mt-1 text-primary">{{ $s['distinct_sold'] }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Alertas Stock Bajo (&le; {{ $low_stock_threshold }})</small>
                            <h4 class="mb-0 mt-1 text-danger">{{ $s['low_stock_count'] }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Sin Movimiento (con stock)</small>
                            <h4 class="mb-0 mt-1 text-warning">{{ $s['no_movement_count'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <h6>Top 25 Productos Más Vendidos</h6>
                <table class="table table-striped text-nowrap">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Producto</th>
                            <th>Categoría</th>
                            <th>Tipo</th>
                            <th>Uds. Vendidas</th>
                            <th>Ingresos</th>
                            <th>Utilidad Est.</th>
                            <th>Stock Almacén</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['top_sold'] as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td><b>{{ $row['name'] }}</b></td>
                                <td>{{ $row['category_name'] }}</td>
                                <td>{{ $row['type'] }}</td>
                                <td><span class="badge bg-primary">{{ $row['units_sold'] }}</span></td>
                                <td>${{ number_format($row['revenue'], 2) }}</td>
                                <td class="text-success fw-bold">${{ number_format($row['profit'], 2) }}</td>
                                <td>
                                    <span class="badge {{ $row['stock'] <= $low_stock_threshold ? 'bg-danger' : 'bg-secondary' }}">
                                        {{ $row['stock'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center">Sin ventas de productos en el periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="row">
                <div class="col-12 col-lg-6">
                    <div class="table-responsive">
                        <h6>Alertas de Stock Bajo (&le; {{ $low_stock_threshold }})</h6>
                        <table class="table table-striped text-nowrap">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Categoría</th>
                                    <th>Stock</th>
                                    <th>Precio</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data['low_stock'] as $row)
                                    <tr>
                                        <td><b>{{ $row['name'] }}</b></td>
                                        <td>{{ $row['category_name'] }}</td>
                                        <td><span class="badge bg-danger">{{ $row['stock'] }}</span></td>
                                        <td>${{ number_format($row['price'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center">Sin alertas de stock bajo.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12 col-lg-6">
                    <div class="table-responsive">
                        <h6>Productos Sin Movimiento en el Periodo (Top 25 por Stock)</h6>
                        <table class="table table-striped text-nowrap">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Categoría</th>
                                    <th>Stock</th>
                                    <th>Capital Inmovilizado</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data['no_movement'] as $row)
                                    <tr>
                                        <td><b>{{ $row['name'] }}</b></td>
                                        <td>{{ $row['category_name'] }}</td>
                                        <td>{{ $row['stock'] }}</td>
                                        <td>${{ number_format($row['inventory_value'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center">Todos los productos con stock tuvieron ventas.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        {{-- =================================================================
             4. AUDITORÍA DE DESCUENTOS, REGALOS Y PROMOCIONES
             ================================================================= --}}
        @elseif ($tab === 'discounts')
            @php $s = $data['summary']; @endphp
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Total Descuentos</small>
                            <h4 class="mb-0 mt-1 text-danger">${{ number_format($s['total_discounts'], 2) }}</h4>
                            <small class="text-muted">{{ number_format($s['discount_pct'], 1) }}% de venta bruta</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Por Prod. UDV</small>
                            <h4 class="mb-0 mt-1">${{ number_format($s['disc_products'], 2) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Por Volumen / Compra</small>
                            <h4 class="mb-0 mt-1">${{ number_format($s['disc_purchase'], 2) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Productos Regalados</small>
                            <h4 class="mb-0 mt-1 text-primary">${{ number_format($s['disc_gift'], 2) }}</h4>
                            <small class="text-muted">{{ $s['gift_items'] }} pzas en {{ $s['discounted_sales_count'] }} ventas</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <h6>Descuentos y Regalos por Vendedor / UDV</h6>
                <table class="table table-striped text-nowrap">
                    <thead>
                        <tr>
                            <th>Vendedor</th>
                            <th>UDV</th>
                            <th>Venta Bruta</th>
                            <th>Desc. Prod. UDV</th>
                            <th>Desc. Compra</th>
                            <th>Regalos ($)</th>
                            <th>Pzas Regalo</th>
                            <th>Total Desc.</th>
                            <th>% s/ Venta</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['by_seller'] as $row)
                            <tr>
                                <td><b>{{ $row['seller_name'] }}</b></td>
                                <td>{{ $row['udv_name'] }}</td>
                                <td>${{ number_format($row['gross_sales'], 2) }}</td>
                                <td>${{ number_format($row['disc_products'], 2) }}</td>
                                <td>${{ number_format($row['disc_purchase'], 2) }}</td>
                                <td>${{ number_format($row['disc_gift'], 2) }}</td>
                                <td>{{ $row['gift_items'] }}</td>
                                <td class="text-danger fw-bold">${{ number_format($row['total_discounts'], 2) }}</td>
                                <td>
                                    <span class="badge {{ $row['discount_pct'] > 10 ? 'bg-danger' : 'bg-secondary' }}">
                                        {{ number_format($row['discount_pct'], 1) }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="text-center">Sin descuentos registrados en este periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="table-responsive">
                <h6>Últimas Ventas con Descuento o Regalo (máx. 50)</h6>
                <table class="table table-striped text-nowrap">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Fecha</th>
                            <th>Vendedor</th>
                            <th>Cliente</th>
                            <th>Antes Desc.</th>
                            <th>Total Desc.</th>
                            <th>Regalos</th>
                            <th>Total Final</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['details'] as $sale)
                            @php
                                $sumDisc = $sale->discount_for_gift_products + $sale->discount_for_purchase_quantity + $sale->discount_for_products;
                            @endphp
                            <tr>
                                <td>#{{ $sale->id }}</td>
                                <td>{{ \Carbon\Carbon::parse($sale->created_at)->format('d/m/Y H:i') }}</td>
                                <td>{{ $sale->seller->name ?? 'N/A' }}</td>
                                <td>{{ $sale->client->name ?? 'Anónimo' }}</td>
                                <td>${{ number_format($sale->total_before_discounts, 2) }}</td>
                                <td class="text-danger">-${{ number_format($sumDisc, 2) }}</td>
                                <td>{{ $sale->gift_products }}</td>
                                <td><b>${{ number_format($sale->total, 2) }}</b></td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center">No hay ventas con descuento en el periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        {{-- =================================================================
             5. REPORTE CONSOLIDADO DE MERMAS
             ================================================================= --}}
        @elseif ($tab === 'losses')
            @php $s = $data['summary']; @endphp
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Costo Perdido Total</small>
                            <h4 class="mb-0 mt-1 text-danger">${{ number_format($s['total_cost_lost'], 2) }}</h4>
                            <small class="text-muted">{{ $s['events'] }} registros · {{ $s['total_units'] }} uds.</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Mermas Almacén</small>
                            <h4 class="mb-0 mt-1">${{ number_format($s['warehouse_cost'], 2) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Mermas en UDVs</small>
                            <h4 class="mb-0 mt-1">${{ number_format($s['udv_cost'], 2) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Unidades Mermadas</small>
                            <h4 class="mb-0 mt-1">{{ $s['total_units'] }}</h4>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <h6>Resumen por Ubicación</h6>
                <table class="table table-striped text-nowrap">
                    <thead>
                        <tr>
                            <th>Ubicación</th>
                            <th>Registros</th>
                            <th>Unidades</th>
                            <th>Costo Perdido</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['by_location'] as $row)
                            <tr>
                                <td><b>{{ $row['location'] }}</b></td>
                                <td>{{ $row['events'] }}</td>
                                <td>{{ $row['units'] }}</td>
                                <td class="text-danger fw-bold">${{ number_format($row['cost_lost'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center">No se registraron mermas en este periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="table-responsive">
                <h6>Detalle de Mermas</h6>
                <table class="table table-striped text-nowrap">
                    <thead>
                        <tr>
                            <th>Folio</th>
                            <th>Fecha</th>
                            <th>Producto</th>
                            <th>Ubicación</th>
                            <th>Unidades</th>
                            <th>Costo Unit.</th>
                            <th>Costo Perdido</th>
                            <th>Concepto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['rows'] as $row)
                            <tr>
                                <td>#{{ $row['id'] }}</td>
                                <td>{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y H:i') }}</td>
                                <td><b>{{ $row['product_name'] }}</b></td>
                                <td>{{ $row['location'] }}</td>
                                <td>{{ $row['units'] }}</td>
                                <td>${{ number_format($row['unit_cost'], 2) }}</td>
                                <td class="text-danger fw-bold">${{ number_format($row['cost_lost'], 2) }}</td>
                                <td>{{ $row['concept'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center">Sin registros de merma en el periodo seleccionado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        {{-- =================================================================
             6. CARTERA DE CLIENTES (ACTIVOS VS INACTIVOS)
             ================================================================= --}}
        @elseif ($tab === 'clients')
            @php $s = $data['summary']; @endphp
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Clientes Activos (Periodo)</small>
                            <h4 class="mb-0 mt-1 text-success">{{ $s['active_count'] }}</h4>
                            <small class="text-muted">de {{ $s['total_clients'] }} registrados</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Inactivos (&gt; {{ $inactive_days }} días)</small>
                            <h4 class="mb-0 mt-1 text-danger">{{ $s['inactive_count'] }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Facturación Clientes</small>
                            <h4 class="mb-0 mt-1 text-primary">${{ number_format($s['active_revenue'], 2) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Ticket Promedio</small>
                            <h4 class="mb-0 mt-1">${{ number_format($s['avg_ticket'], 2) }}</h4>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <h6>Mejores Clientes Activos en el Periodo</h6>
                <table class="table table-striped text-nowrap">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Cliente / Negocio</th>
                            <th>Teléfono</th>
                            <th>Compras</th>
                            <th>Total Comprado</th>
                            <th>Ticket Promedio</th>
                            <th>Última Compra</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['active_clients'] as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                <td>
                                    <b>{{ $row['name'] }}</b><br>
                                    <small class="text-muted">{{ $row['business'] }}</small>
                                </td>
                                <td>{{ $row['phone'] }}</td>
                                <td><span class="badge bg-success">{{ $row['purchases_count'] }}</span></td>
                                <td class="fw-bold">${{ number_format($row['total_spent'], 2) }}</td>
                                <td>${{ number_format($row['avg_ticket'], 2) }}</td>
                                <td>{{ \Carbon\Carbon::parse($row['last_purchase'])->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center">Sin compras asignadas a clientes en el periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="table-responsive">
                <h6>Clientes Inactivos (sin compra en los últimos {{ $inactive_days }} días)</h6>
                <table class="table table-striped text-nowrap">
                    <thead>
                        <tr>
                            <th>Cliente / Negocio</th>
                            <th>Teléfono</th>
                            <th>Dirección</th>
                            <th>Compras Históricas</th>
                            <th>Última Compra</th>
                            <th>Días sin Compra</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['inactive_clients'] as $row)
                            <tr>
                                <td>
                                    <b>{{ $row['name'] }}</b><br>
                                    <small class="text-muted">{{ $row['business'] }}</small>
                                </td>
                                <td>{{ $row['phone'] }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($row['address'], 45) }}</td>
                                <td>{{ $row['lifetime_purchases'] }}</td>
                                <td>{{ $row['last_purchase'] ? \Carbon\Carbon::parse($row['last_purchase'])->format('d/m/Y') : 'Nunca' }}</td>
                                <td>
                                    <span class="badge bg-danger">
                                        {{ $row['days_inactive'] !== null ? $row['days_inactive'] . ' días' : 'Sin compras' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center">Todos los clientes han comprado recientemente.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        {{-- =================================================================
             7. GASTOS AGRUPADOS POR CONCEPTO
             ================================================================= --}}
        @elseif ($tab === 'expenses_by_concept')
            @php $s = $data['summary']; @endphp
            <div class="row g-3 mb-3">
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Gasto Total</small>
                            <h4 class="mb-0 mt-1 text-danger">${{ number_format($s['total_amount'], 2) }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Conceptos Distintos</small>
                            <h4 class="mb-0 mt-1">{{ $s['concepts_count'] }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Movimientos</small>
                            <h4 class="mb-0 mt-1">{{ $s['items_count'] }}</h4>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <small class="text-muted text-uppercase fw-bold">Mayor Rubro</small>
                            <h5 class="mb-0 mt-1 text-primary">{{ $s['top_concept'] }}</h5>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-12 col-lg-6">
                    <div class="table-responsive">
                        <h6>Resumen por Concepto</h6>
                        <table class="table table-striped text-nowrap">
                            <thead>
                                <tr>
                                    <th>Concepto</th>
                                    <th>Movimientos</th>
                                    <th>Total</th>
                                    <th>%</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data['by_concept'] as $row)
                                    <tr>
                                        <td><b>{{ $row['concept'] }}</b></td>
                                        <td>{{ $row['items_count'] }}</td>
                                        <td class="text-danger fw-bold">${{ number_format($row['total_amount'], 2) }}</td>
                                        <td>{{ number_format($row['pct'], 1) }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center">Sin gastos en este periodo.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="col-12 col-lg-6">
                    <div class="table-responsive">
                        <h6>Resumen por UDV / Almacén</h6>
                        <table class="table table-striped text-nowrap">
                            <thead>
                                <tr>
                                    <th>Unidad</th>
                                    <th>Folios</th>
                                    <th>Total</th>
                                    <th>%</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data['by_location'] as $row)
                                    <tr>
                                        <td><b>{{ $row['location'] }}</b></td>
                                        <td>{{ $row['bills_count'] }}</td>
                                        <td class="text-danger fw-bold">${{ number_format($row['total_amount'], 2) }}</td>
                                        <td>{{ number_format($row['pct'], 1) }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-center">Sin gastos en este periodo.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <h6>Detalle de Gastos (últimos 100)</h6>
                <table class="table table-striped text-nowrap">
                    <thead>
                        <tr>
                            <th>Folio Bill</th>
                            <th>Fecha</th>
                            <th>Unidad</th>
                            <th>Concepto</th>
                            <th>Descripción</th>
                            <th>Monto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($data['details'] as $row)
                            <tr>
                                <td>#{{ $row['bill_id'] }}</td>
                                <td>{{ \Carbon\Carbon::parse($row['date'])->format('d/m/Y H:i') }}</td>
                                <td>{{ $row['location'] }}</td>
                                <td><b>{{ $row['concept'] }}</b></td>
                                <td>{{ $row['description'] }}</td>
                                <td class="text-danger fw-bold">${{ number_format($row['amount'], 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center">Sin gastos detallados en el periodo.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
