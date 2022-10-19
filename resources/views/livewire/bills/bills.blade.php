<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12 mb-5">
        <img class="col-12 col-md-8 col-lg-6" style="position: absolute; left: 0;" src="{{ asset('images/BARRAGASTOS.svg') }}" alt="">
    </div>
    <div class="mb-3"></div>
    <form class="row g-3">
        <div class="col-auto">
            <label for="user_id">Buscar unidad de gasto</label>
            <select wire:model="udv_id" class="form-control">
                <option value="" selected>Todos</option>
                <option value="Almacen">Almacen</option>
                @foreach ($udvs as $udv)
                    <option value="{{ $udv->id }}">{{ $udv->name }}</option>
                @endforeach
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
        @can('Crear gastos')
            <div class="col-auto d-flex align-items-end">
                <a href="{{ route('add-bill', 'almacen') }}" class="btn btn-primary">Crear <i class="fas fa-plus"></i></a>
            </div>
        @endcan
</form>
       
    </form>
    <div class="col-12">
        <h6 class="text-end">
            <b>Gastos totales:</b>  ${{ number_format($total_expenses,2) }}
        </h6>
    </div>
    <div class="table-responsive">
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
                                <button wire:click.prevent="viewDetails({{ $bill->id }})" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#expenseDetail"><i class="fas fa-info-circle"></i></button>
                            </td>
                        </tr>
                    @endforeach 
                @endif
                
            </tbody>
        </table>
        {{ $bills->links() }}
    </div>
    
    <!-- Modal Detalles de gastos -->
    <div class="modal fade" id="expenseDetail" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
            <h5 class="modal-title" id="staticBackdropLabel">Detalles de costo</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-center">
                    <div class="spinner-border text-info" wire:loading wire:target="viewDetails"></div>     
                </div>
                <table class="table table-striped text-nowrap" wire:loading.remove wire:target="viewDetails">
                    <thead>
                        <th>Concepto</th>
                        <th>Description</th>
                        <th>Costo</th>
                    </thead>
                    <tbody>
                        @if($expeseDetails)
                            @foreach ($expeseDetails as $detail)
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
