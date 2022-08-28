<div class="row d-flex justify-content-center align-items-top mt-4">
    <div class="row col-12 d-flex justify-content-center mb-4">
        <div class="col-12 col-md-4">
            <input id="codeUdv" wire:keydown.enter.prevent="ScanCode(document.getElementById('codeUdv').value)" type="text" class="form-control text-center" placeholder="Cargar producto">
        </div>
    </div>
    {{-- <div class="col-12 col-md-12 mb-1">
        @include('livewire.sales.partials.client')
    </div> --}}
    <div class="col-12 col-md-8">
        
        <div class="card col-12">
            <div class="card-body col-12">
                @if ($total > 0)
                    <div class="table-responsive">
                        <table class="table table-striped text-nowrap">
                            <thead>
                            <tr>
                                    <th></th>
                                    <th>Nombre</th>
                                    <th>Precio</th>
                                    <th>Cant.</th>
                                    <th>Importe</th>
                                    <th>Acciones</th>
                            </tr>
                            </thead>
                            <tbody>
                                @foreach ($cart as $item)
                                    <tr>
                                        <td>
                                            @if (count($item->attributes) > 0)
                                                <span>
                                                    <img src="{{ asset('products/'. $item->attributes->image) }}" alt="producto" height="90" width="90" class="rounded"/>
                                                </span>
                                            @endif
                                        </td>
                                        <td>{{ $item->name }}</td>
                                        <td>${{ number_format($item->price,2) }}</td>
                                        <td>
                                            <input type="number" id="udv{{ $item->id }}" wire:change="updateQuantity({{ $item->id }}, document.getElementById('udv'+{{ $item->id }}).value)" class="form-control" value="{{ $item->quantity }}">                          
                                        </td>
                                        <td>
                                            ${{ number_format(($item->price * $item->quantity), 2) }}
                                        </td>
                                        <td>
                                            <button class="btn btn-secondary" wire:click="removeItem({{ $item->id }})">Eliminar</button>
                                            <button class="btn btn-secondary" wire:click="decreaseQuantity({{ $item->id }})">Decrementar</button>
                                            <button class="btn btn-secondary" wire:click="increaseQuantity({{ $item->id }})">Incrementar</button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <h5 class="text-center text-muted">Agregar producto a la unidad</h5>
                @endif

                <div wire:loading.inline wire:target="saveSale">
                    <h4 class="text-danger text-center">Cargando unidad...</h4>
                </div>
                
            </div>
        </div>

    </div>
   
    <div class="col-12 col-md-4">
        <div class="card col-12">
            <div class="card-body col-12">
                <h5 class="text-center mb-4">RESUMEN DE STOCK</h5>
                <div class="col-12">
                    <h2>TOTAL: ${{ number_format($total,2) }}</h2>
                </div>
                <div class="col-12">
                    <h4>Articulos: {{ $itemsQuantity }}</h4>
                </div>
                <div class="row justify-content-between mt-4">
                    <div class="col-12 col-lg-6">
                        @if ($total > 0)
                            <button wire:click="clearCart()" class="btn btn-dark">Cancelar carga</button>
                        @endif
                    </div>
                    <div class="col-12 col-lg-6">
                        @if ($total > 0)
                            <button wire:click="saveSale" class="btn btn-dark">Cargar unidad</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('backlink', 'udvs');
        })
    </script>

</div>


