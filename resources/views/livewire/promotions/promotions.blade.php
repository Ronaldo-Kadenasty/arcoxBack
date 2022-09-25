<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">PROMOCIONES</h1>
    </div>
    <form class="row g-3">
        @can('Crear promociones')
            <div class="col-auto d-flex align-items-end">
                <a href="{{ route('add-promotion') }}" class="btn btn-primary">Crear <i class="fas fa-plus"></i></a>
            </div>
        @endcan
    </form>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Nombre de promoción</th>
                <th>Descripción</th>
                <th>Estatus</th>
                <th>Fecha limite de promoción</th>
                <th>Productos de la promoción</th>
                <th>Editar</th>
            </thead>
            <tbody>
                @foreach ($promotions as $promotion)
                    <tr>
                        <td>{{ $promotion->name }}</td>
                        <td class="text-wrap">{{ $promotion->description }}</td>
                        <td>
                            <button wire:click.prevent="changeStatus({{ $promotion->id }})" class="btn @if($promotion->status) btn-danger @else btn-primary @endif">@if($promotion->status) Desactivar @else Activar @endif</button>
                        </td>
                        <td>
                            @if($promotion->activate_by_date)
                                Promoción valida del <b>{{ $promotion->from }}</b> al <b>{{ $promotion->to }}</b> 
                            @else 
                                Sin limite mientras este activa
                            @endif
                        </td>
                        <td>
                            <button wire:click.prevent="viewDetails({{ $promotion->id }})" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#promotionDetail"><i class="fas fa-info-circle"></i></button>
                        </td>
                        <td> 
                            @can('Editar promociones')
                            <a href="{{ route('edit-promotion', $promotion->id) }}" class="btn btn-primary"><i class="fas fa-edit"></i></a>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $promotions->links() }}
    </div>

    <!-- Modal Detalles de producto -->
    <div class="modal fade" id="promotionDetail" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
            <h5 class="modal-title" id="staticBackdropLabel">Productos de la promoción</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-center">
                    <div class="spinner-border text-info" wire:loading wire:target="viewDetails"></div>     
                </div>
                <table class="table table-striped text-nowrap" wire:loading.remove wire:target="viewDetails">
                    <thead>
                        <th>Producto</th>
                    </thead>
                    <tbody>
                        @if($promotionDetails)
                            @foreach ($promotionDetails as $detail)
                                <tr>
                                    <td>{{ $detail->product->name }}</td>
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
