
<div class="card col-12">
    <div class="card-body col-12">
        @if ($total > 0)
            <div class="table-responsive">
                <table class="table table-striped text-nowrap">
                    <thead>
                    <tr>
                            <th></th>
                            <th>Descripción</th>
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
                                            <img src="{{ asset($item->attributes->image) }}" alt="producto" height="50" width="50" class="rounded"/>
                                        </span>
                                    @endif
                                </td>
                                <td>{{ $item->name }}</td>
                                <td>${{ number_format($item->price,2) }}</td>
                                <td>
                                    <input type="number" id="r{{ $item->id }}" wire:change="updateQuantity({{ $item->id }}, document.getElementById('r'+{{ $item->id }}).value)" class="form-control" value="{{ $item->quantity }}">                          
                                </td>
                                <td>
                                    ${{ number_format(($item->price * $item->quantity), 2) }}
                                </td>
                                <td>
                                    <button class="btn btn-danger" wire:click="removeItem({{ $item->id }})"><i class="fas fa-trash"></i></button>
                                    <button class="btn btn-primary" wire:click="decreaseQuantity({{ $item->id }})"><i class="fas fa-minus"></i></button>
                                    <button class="btn btn-primary" wire:click="increaseQuantity({{ $item->id }})"><i class="fas fa-plus"></i></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <h5 class="text-center text-muted">Agregar productor a la venta</h5>
        @endif

        <div wire:loading.inline wire:target="saveSale">
            <h4 class="text-danger text-center">Guardando venta...</h4>
        </div>
        
    </div>
</div>
