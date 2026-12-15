<div class="row d-flex justify-content-center align-items-center">
    <form class="row g-3">
        @if(!$isAdvanced)
        <div class="col-auto">
            <label for="user_id">Buscar por vendedor</label>
            <select wire:model="user_id" class="form-control">
                <option value="" selected>Todos</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        @else
        <div class="col-auto">
            <label for="udv_id">Unidad de venta (UDV)</label>
            <select wire:model="udv_id" id="udv_id" class="form-control">
                <option value="">Todas</option>
                <option value="almacen">Almacén</option>
                @foreach ($udvs as $udv)
                    <option value="{{ $udv->id }}">{{ $udv->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="col-auto">
            <label for="reportType">Tipo de reporte</label>
            <select wire:model="reportType" class="form-control">
                <option value="0" selected>Venta por día</option>
                <option value="1">Ventas por fechas</option>
                <option value="2">Visitas de tiendas</option>
                @if (!empty($enabledAdvancedReports))
                    <optgroup label="Reportes Avanzados">
                        @foreach ($enabledAdvancedReports as $advKey => $advMeta)
                            <option value="{{ $advKey }}">{{ $advMeta['label'] }}</option>
                        @endforeach
                    </optgroup>
                @endif
            </select>
        </div>
        <div class="col-auto">
            <label for="from">{{ $reportType == '2' || $reportType == '0' ? 'Fecha' : 'Fecha inicial' }}</label>
            <input wire:model="from" type="date" class="form-control" placeholder="Fecha Inicial">
        </div>
        @if($reportType == '1' || $isAdvanced)
        <div class="col-auto">
            <label for="to">Fecha final</label>
            <input wire:model="to" type="date" class="form-control" placeholder="Fecha final">
        </div>
        @endif

        @if($isAdvanced && $reportType === 'top_products')
        <div class="col-auto">
            <label for="category_id">Categoría</label>
            <select wire:model="category_id" id="category_id" class="form-control">
                <option value="">Todas</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <label for="low_stock_threshold">Stock bajo (&le;)</label>
            <input wire:model.lazy="low_stock_threshold" id="low_stock_threshold" type="number" min="0" class="form-control" style="width: 110px;">
        </div>
        @endif

        @if($isAdvanced && $reportType === 'clients')
        <div class="col-auto">
            <label for="inactive_days">Inactivos (&gt; días)</label>
            <input wire:model.lazy="inactive_days" id="inactive_days" type="number" min="1" class="form-control" style="width: 110px;">
        </div>
        @endif

        <div class="col-auto d-flex align-items-end gap-1 flex-wrap">
            @if($isAdvanced)
                <button type="button" wire:click="setQuickRange('today')" class="btn btn-outline-secondary btn-sm">Hoy</button>
                <button type="button" wire:click="setQuickRange('7d')" class="btn btn-outline-secondary btn-sm">7 días</button>
                <button type="button" wire:click="setQuickRange('14d')" class="btn btn-outline-secondary btn-sm">14 días</button>
                <button type="button" wire:click="setQuickRange('month')" class="btn btn-outline-secondary btn-sm">Este mes</button>
            @endif
            <button type="button" wire:click="resetFilters" class="btn btn-dark">Resetear filtros</button>
        </div>
        @can('Exportar reporte de ventas')
            @php
                $effectiveFrom = $from ?: \Carbon\Carbon::now()->format('Y-m-d');
            @endphp
            @if($isAdvanced)
                <div class="col-auto d-flex align-items-end">
                    <a
                        href="{{ route('advanced-reports-pdf', [
                            'report' => $reportType,
                            'from' => $advancedDates['from_date'],
                            'to' => $advancedDates['to_date'],
                            'udv_id' => $udv_id,
                            'category_id' => $category_id,
                            'low_stock_threshold' => $low_stock_threshold,
                            'inactive_days' => $inactive_days,
                        ]) }}"
                        target="_blank"
                        class="btn btn-primary"
                    >
                        <i class="fas fa-file-pdf me-1"></i> Exportar PDF
                    </a>
                </div>
            @elseif($reportType == '1' && $from && $to)
                <div class="col-auto d-flex align-items-end">
                    <a href="{{ route('sales-report-by-date-pdf', ['reportType' => $reportType, 'from' => $from, 'to' => $to, 'user_id' => $user_id]) }}" target="_blank" class="btn btn-success">Reporte completo</a>
                    &nbsp;
                    <a href="{{ route('ticket-sales-report-pdf', ['reportType' => $reportType, 'from' => $from, 'to' => $to, 'user_id' => $user_id]) }}" target="_blank" class="btn btn-secondary"><i class="fas fa-receipt"></i> Ticket Detalles</a>
                    &nbsp;
                    <a href="{{ route('sales-report-by-date-excel', ['reportType' => $reportType, 'from' => $from, 'to' => $to, 'user_id' => $user_id]) }}" target="_blank" class="btn btn-outline-success"><i class="fas fa-file-excel"></i> Excel</a>
                </div>
            @elseif($reportType == '0')
                <div class="col-auto d-flex align-items-end">
                    <a href="{{ route('daily-sales-report-pdf', ['reportType' => $reportType, 'user_id' => $user_id, 'from' => $effectiveFrom]) }}" target="_blank" class="btn btn-primary"><i class="fas fa-file-export"></i> Reporte completo</a>
                    &nbsp;
                    <a href="{{ route('ticket-sales-report-pdf', ['reportType' => $reportType, 'from' => $effectiveFrom, 'user_id' => $user_id]) }}" target="_blank" class="btn btn-secondary"><i class="fas fa-receipt"></i> Ticket Detalles</a>
                    &nbsp;
                    <a href="{{ route('daily-sales-report-excel', ['reportType' => $reportType, 'user_id' => $user_id, 'from' => $effectiveFrom]) }}" target="_blank" class="btn btn-outline-success"><i class="fas fa-file-excel"></i> Excel</a>
                </div>
            @elseif($reportType == '2')
                <div class="col-auto d-flex align-items-end">
                    <a href="{{ route('visits-report-pdf', ['reportType' => $reportType, 'user_id' => $user_id, 'from' => $effectiveFrom]) }}" target="_blank" class="btn btn-info text-white"><i class="fas fa-map-marked-alt"></i> Exportar Visitas</a>
                </div>
            @endif
        @endcan

    </form>

    @if($isAdvanced)
        <div class="col-12 mt-3" wire:loading>
            <div class="text-center my-2">
                <div class="spinner-border text-primary spinner-border-sm" role="status"></div>
                <span class="ms-2 text-muted">Calculando reporte...</span>
            </div>
        </div>
        <div class="col-12 mt-3" wire:loading.remove>
            @include('livewire.reports.partials.report-sections', [
                'tab' => $reportType,
                'data' => $advancedData,
                'dates' => $advancedDates,
                'low_stock_threshold' => $low_stock_threshold,
                'inactive_days' => $inactive_days,
            ])
        </div>
    @else
    <div class="col-12">
        <h6 class="text-end mt-2">
            <b>Ventas totales:</b>  ${{ number_format($total_sales,2) }} {{-- - <b>Articulos totales:</b>  {{ $total_items }} --}} <br>
            <b>Gastos totales:</b> ${{ number_format($total_expenses,2) }} <br>
            <b>Total:</b> ${{ number_format($total_sales - $total_expenses,2) }}
        </h6>
    </div>
    @if($reportType == '2')
    <div class="table-responsive mt-3">
        <h6 class="text-start">Visitas de tiendas del {{ $from ? \Carbon\Carbon::parse($from)->format('d/m/Y') : \Carbon\Carbon::now()->format('d/m/Y') }}</h6>
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Cliente / Negocio</th>
                <th>Nombre</th>
                <th>Email</th>
                <th>Dirección</th>
                <th>Teléfono</th>
            </thead>
            <tbody>
                @if ($visits && count($visits) <= 0)
                    <tr>
                        <td colspan="5">No se encontraron visitas en la fecha seleccionada</td>
                    </tr>
                @elseif($visits)
                    @foreach ($visits as $visit)
                        <tr>
                            <td>{{ $visit->business ?? 'N/A' }}</td>
                            <td>{{ $visit->name }}</td>
                            <td>{{ $visit->email }}</td>
                            <td>{{ $visit->address }}</td>
                            <td>{{ $visit->phone }}</td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
        @if($visits)
            {{ $visits->links() }}
        @endif
    </div>
    @else
    <div class="table-responsive">
        <h6 class="text-start">Ventas
            @if ($from && $to && $reportType == '1')
                del {{ $from }} al {{ $to }}
            @else
                del día
            @endif
        </h6>
        <table class="table table-striped text-nowrap">
            <thead>
                <th><small>Folio</small></th>
                <th>Estado</th>
                <th>Cliente</th>
                <th>Venta (Detalles)</th>
                <th>Total antes desc.</th>
                <th>Descuentos aplicados</th>
                <th>Total</th>
                <th>Fecha</th>
            </thead>
            <tbody>
                @if ($sales && count($sales) <= 0)
                    <tr>
                        <td colspan="8">No se encontraron ventas en el rango de fechas seleccionado</td>
                    </tr>
                @elseif($sales)
                    @foreach ($sales as $sale)
                        @php
                            $rowStyle = $sale->status == 'cancelled' ? 'background-color: #f8d7da !important;' : ($sale->status == 'pending' ? 'background-color: #e2e3e5 !important;' : '');
                        @endphp
                        <tr style="{{ $rowStyle }}">
                            <td><small>{{ $sale->id }}</small></td>
                            <td>
                                @if($sale->status == 'paid')
                                    <span class="badge bg-success">Pagado</span>
                                @elseif($sale->status == 'pending')
                                    <span class="badge bg-secondary text-dark">Pendiente</span>
                                @elseif($sale->status == 'cancelled')
                                    <span class="badge bg-danger">Cancelado</span>
                                @else
                                    <span class="badge bg-info">{{ ucfirst($sale->status) }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($sale->client)
                                    {{ $sale->client->name }}
                                @else
                                    Anonimo
                                @endif
                            </td>
                            <td style="white-space: nowrap; min-width: 300px;">
                                <div style="font-size: 0.85em; margin-bottom: 5px;">
                                    <strong>Artículos totales:</strong> {{ $sale->items }} | 
                                    <strong>Artículos regalados:</strong> {{ $sale->gift_products }}
                                </div>
                                <ul class="list-unstyled mb-0" style="font-size: 0.85em;">
                                @foreach($sale->details as $detail)
                                    @php
                                        $highlightStyle = $detail->discount > 0 ? 'background-color: cornflowerblue; color: #ffffff; padding: 2px 5px; border-radius: 3px;' : '';
                                    @endphp
                                    <li style="margin-bottom: 2px;">
                                        <span style="{{ $highlightStyle }}">
                                            <b>{{ $detail->quantity }}x</b> {{ $detail->product->name ?? 'Producto no encontrado' }} (P.U: ${{ number_format($detail->price, 2) }} @if($detail->discount > 0) | Desc: ${{ number_format($detail->discount, 2) }} @endif)
                                        </span>
                                    </li>
                                @endforeach
                                </ul>
                            </td>
                            <td>${{ number_format($sale->total_before_discounts, 2) }}</td>
                            <td style="font-size: 0.85em;">
                                <ul class="list-unstyled mb-0">
                                    <li><b>Regalado:</b> ${{ number_format($sale->discount_for_gift_products, 2) }}</li>
                                    <li><b>Por compra:</b> ${{ number_format($sale->discount_for_purchase_quantity, 2) }}</li>
                                    <li><b>Por prod. UDV:</b> ${{ number_format($sale->discount_for_products, 2) }}</li>
                                </ul>
                            </td>
                            <td>${{ number_format($sale->total, 2) }}</td>
                            <td>{{ \Carbon\Carbon::parse($sale->created_at)->format('d/m/Y H:i') }}</td>
                        </tr>
                    @endforeach
                @endif

            </tbody>
        </table>
        @if($sales)
            {{ $sales->links() }}
        @endif
    </div>
    <br>
    <div class="table-responsive">
        <h6 class="text-start">Gastos
            @if ($from && $to && $reportType == '1')
                del {{ $from }} al {{ $to }}
            @else
                del día
            @endif
        </h6>
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Folio</th>
                <th>Unidad de gasto</th>
                <th>Total de gastos</th>
                <th>Fecha</th>
                <th>Detalles</th>
            </thead>
            <tbody>
                @if ($bills && count($bills) <= 0)
                    <tr>
                        <td colspan="5">No se encontraron gastos en el rango de fechas seleccionado</td>
                    </tr>
                @elseif($bills)
                    @foreach ($bills as $bill)
                        <tr>
                            <td>{{ $bill->id }}</td>
                            <td>
                                @if ($bill->udv_id != null)
                                    GASTO DE UDV <b>{{ $bill->udv->name }}</b>
                                @else
                                    GASTO DE ALMACEN
                                @endif
                            </td>
                            <td>${{ number_format($bill->total_expenses, 2) }}</td>
                            <td>{{ $bill->created_at }}</td>
                            <td>
                                <button wire:click.prevent="viewDetailsBills({{ $bill->id }})" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#expenseDetailReport"><i class="fas fa-info-circle"></i></button>
                            </td>
                        </tr>
                    @endforeach
                @endif

            </tbody>
        </table>
        @if($bills)
            {{ $bills->links() }}
        @endif
    </div>
    @endif
    @endif

     <!-- Modal Detalles de gastos en reportes -->
    <div class="modal fade" id="expenseDetailReport" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
            <h5 class="modal-title" id="staticBackdropLabel">Detalles de costo</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-center">
                    <div class="spinner-border text-info" wire:loading wire:target="viewDetailsBills"></div>
                </div>
                <table class="table table-striped text-nowrap" wire:loading.remove wire:target="viewDetailsBills">
                    <thead>
                        <th>Concepto</th>
                        <th>Description</th>
                        <th>Costo</th>
                    </thead>
                    <tbody>
                        @if($expenseDetails)
                            @foreach ($expenseDetails as $detail)
                                <tr>
                                    <td>{{ $detail->concept }}</td>
                                    <td>{{ $detail->description }}</td>
                                    <td>${{ number_format($detail->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
            <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
            </div>
        </div>
        </div>
    </div>

    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('changeLabel', 'images/BARRAHISTORIALDEVENTAS.svg');
        });
    </script>

</div>
