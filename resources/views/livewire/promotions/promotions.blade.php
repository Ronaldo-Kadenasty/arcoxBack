<div class="row d-flex justify-content-center align-items-center">
    <div class="col-12">
        <h1 class="text-center">PROMOCIONES</h1>
    </div>
    <form class="row g-3">
        {{-- @can('Crear promociones')
            <div class="col-auto d-flex align-items-end">
                <a href="{{ route('add-promotion') }}" class="btn btn-primary">Crear <i class="fas fa-plus"></i></a>
            </div>
        @endcan --}}
    </form>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Tipo de promoción</th>
                <th>Descripción</th>
                <th>Productos de la promoción</th>
                <th>Editar</th>
            </thead>
            <tbody>
                @foreach ($promotions as $promotion)
                    <tr>
                        <td>{{ $promotion->code }}</td>
                        <td class="text-wrap">{{ $promotion->description }}</td>

                        <td>
                            @if($promotion->code != 'DxC')
                            <button wire:click.prevent="viewDetails({{ $promotion->id }})" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#promotionDetail"><i class="fas fa-info-circle"></i></button>
                            @endif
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
                        <th>Promoción</th>
                        <th>Producto regalado</th>
                    </thead>
                    <tbody>

                        @foreach ($promotionDetails as $detail)
                            <tr>
                                <td>
                                    @if ($detail->promotion->code == 'CxP')
                                        Compra ${{ number_format($detail->amount,2) }}
                                    @elseif ($detail->promotion->code == 'CPxP')
                                        Compra {{ $detail->total_items }} {{ $detail->product->name ?? 'Producto eliminado' }}
                                    @elseif ($detail->promotion->code == 'PxQR')
                                        Producto regalado por QR en UDV
                                    @endif
                                </td>
                                <td>
                                   @foreach ($detail->promotionProducts as $item)
                                       {{ $item->product->name }} <br>
                                   @endforeach
                                </td>
                            </tr>
                        @endforeach 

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
            Livewire.emit('changeLabel', '');
        });
    </script>

</div>
