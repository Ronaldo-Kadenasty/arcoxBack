<div class="row d-flex justify-content-center align-items-center">
    <form class="row g-3">
        <div class="col-auto">
            <label for="user_id">Buscar por vendedor</label>
            <select wire:model="user_id" class="form-control">
                <option value="" selected>Todos</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto">
            <label for="reportType">Tipo de reporte</label>
            <select wire:model="reportType" class="form-control">
                <option value="0" selected>Venta por día</option>
                <option value="1">Ventas por fechas</option>
            </select>
        </div>
        <div class="col-auto">
            <label for="from">Fecha inicial</label>
            <input wire:model="from" type="date" class="form-control" placeholder="Fecha Inicial">
        </div>
        <div class="col-auto">
            <label for="to">Fecha final</label>
            <input wire:model="to" type="date" class="form-control" placeholder="Fecha final">
        </div>

        <div class="col-auto d-flex align-items-end">
            <button type="button" wire:click="resetFilters" class="btn btn-dark">Resetear filtros</button>
        </div>
        @can('Exportar reporte de ventas')
            @if($reportType == '1' && $from && $to)
                <div class="col-auto d-flex align-items-end">
                    <a href="{{ route('sales-report-by-date-pdf', [$reportType, $from, $to]) }}" target="_blank" class="btn btn-success">Exportar PDF</a>
                </div>
                {{-- <div class="col-auto d-flex align-items-end">
                    <a href="{{ route('sales-report-by-date-excel', [$reportType, $from, $to]) }}" target="_blank" class="btn btn-success">Exportar EXCEL</a>
                </div> --}}
            @else
                <div class="col-auto d-flex align-items-end">
                    <a href="{{ route('daily-sales-report-pdf', $reportType) }}" target="_blank" class="btn btn-primary">EXPORTAR PDF <i class="fas fa-file-export"></i></a>
                </div>
                {{-- <div class="col-auto d-flex align-items-end">
                    <a href="{{ route('daily-sales-report-excel', $reportType) }}" target="_blank" class="btn btn-primary">EXCEL <i class="fas fa-file-export"></i></a>
                </div> --}}
            @endif
        @endcan

    </form>
    <div class="col-12">
        <h6 class="text-end mt-2">
            <b>Ventas totales:</b>  ${{ number_format($total_sales,2) }} {{-- - <b>Articulos totales:</b>  {{ $total_items }} --}} <br>
            <b>Gastos totales:</b> ${{ number_format($total_expenses,2) }} <br>
            <b>Total:</b> ${{ number_format($total_sales - $total_expenses,2) }}
        </h6>
    </div>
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
                <th>Folio</th>
                <th>Cliente</th>
                <th>Total antes de descuentos</th>
                <th>Descuento producto regalado</th>
                <th>Descuento por compra</th>
                <th>Descuento por productos UDV</th>
                <th>Total</th>
                <th>Articulos totales</th>
                <th>Articulos regalados</th>
                <th>Fecha</th>
                <th>Detalles</th>
            </thead>
            <tbody>
                @if (count($sales) <= 0)
                    <tr>
                        <td colspan="10">No se encontraron ventas en el rango de fechas seleccionado</td>
                    </tr>
                @else
                    @foreach ($sales as $sale)
                        <tr>
                            <td>{{ $sale->id }}</td>
                            <td>
                                @if ($sale->client)
                                    {{ $sale->client->name }}
                                @else
                                    Anonimo
                                @endif
                            </td>
                            <td>${{ number_format($sale->total_before_discounts, 2) }}</td>
                            <td>${{ number_format($sale->discount_for_gift_products, 2) }}</td>
                            <td>${{ number_format($sale->discount_for_purchase_quantity, 2) }}</td>
                            <td>${{ number_format($sale->discount_for_products, 2) }}</td>
                            <td>${{ number_format($sale->total, 2) }}</td>
                            <td>{{ $sale->items }}</td>
                            <td>{{ $sale->gift_products }}</td>
                            <td>{{ $sale->created_at }}</td>
                            <td>
                                <button wire:click.prevent="viewDetails({{ $sale }})" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#saleDetail"><i class="fas fa-info-circle"></i></button>
                            </td>
                        </tr>
                    @endforeach
                @endif

            </tbody>
        </table>
        {{ $sales->links() }}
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
                @if (count($bills) <= 0)
                    <tr>
                        <td colspan="5">No se encontraron gastos en el rango de fechas seleccionado</td>
                    </tr>
                @else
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
        {{ $bills->links() }}
    </div>

    <!-- Modal Detalles de producto -->
    <div class="modal fade" id="saleDetail" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
            <h5 class="modal-title" id="staticBackdropLabel">Productos de la venta</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-center">
                    <div class="spinner-border text-info" wire:loading wire:target="viewDetails"></div>
                </div>
                <table class="table table-striped text-nowrap" wire:loading.remove wire:target="viewDetails">
                    <thead>
                        <th>Código</th>
                        <th>Producto</th>
                        <th>Precio</th>
                        <th>Articulos</th>
                        <th>Descuento</th>
                        <th>Total</th>
                    </thead>
                    <tbody>
                        @if($saleDetails)
                            @foreach ($saleDetails as $detail)
                                <tr>
                                    <td>{{ $detail->product_id }}</td>
                                    <td>{{ $detail->product->name }}</td>
                                    <td>${{ number_format($detail->price, 2) }}</td>
                                    <td>{{ $detail->quantity }}</td>
                                    <td>${{ number_format($detail->discount, 2) }}</td>
                                    <td>${{ number_format($detail->price * $detail->quantity, 2) }}</td>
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

    </div>
    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('changeLabel', 'images/BARRAHISTORIALDEVENTAS.svg');
        });
    </script>

</div>
