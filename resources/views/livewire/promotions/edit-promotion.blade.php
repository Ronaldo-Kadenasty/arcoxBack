<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h3 class="text-center">
            AGREGAR PRODUCTO PARTICIPANTES A LA PROMOCIÓN 
        </h3>
    </div>

    <div class="row col-12 d-flex justify-content-center">
        <div class="col-12 col-md-8 mb-4">
            <label for="exampleDataList" class="form-label">Producto en promoción</label>
            <input wire:model="product_id" class="@error('product_id') is-invalid @enderror form-control" list="datalistOptions" id="exampleDataList" placeholder="Busca el nombre de un producto...">
            <datalist id="datalistOptions">
                @foreach ($products as $product)
                    <option value="{{ $product->name }}">
                @endforeach
            </datalist>
            @error('product_id')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        @foreach($inputs as $key => $value)
            <div class="col-12 col-md-8">
                <label for="exampleDataList" class="form-label">Producto a regalar </label>
                <input wire:model="gift_product_id.{{ $value }}" class="@error('gift_product_id.'.$value) is-invalid @enderror form-control" list="datalistOptions{{ $value }}" id="exampleDataList{{ $value }}" placeholder="Busca el nombre de un producto...">
                <datalist id="datalistOptions{{ $value }}">
                    @foreach ($products as $product)
                        <option value="{{ $product->name }}">
                    @endforeach
                </datalist>
                @error('gift_product_id.'.$value)
                    <span class="invalid-feedback" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
            <div class="col-12 col-md-12 d-flex justify-content-center">
                <button type="button" class="btn btn-danger" wire:click.prevent="remove({{$key}})">Remover producto</button>
            </div>
        @endforeach
        
        <div class="col-12 d-flex justify-content-center mt-2">
            <button type="button" class="btn btn-success" wire:click.prevent="add({{$i}})">Agregar producto</button>
        </div>

        <div class="col-12 d-flex justify-content-center mt-4">
            <button wire:click.prevent="save" wire:target="save" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
                <span wire:target="save" wire:loading.remove >Guardar</span>
                <div wire:target="save" wire:loading class="mx-auto">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </button>
        </div>
    </div>
    <hr class="my-4">

    <div class="col-12">
        <h3 class="text-center">
            PRODUCTOS PARTICIPANTES EN <b>{{ strtoupper($type_promotion) }}</b>
        </h3>
    </div
    >
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Producto en promoción</th>
                <th>Producto regalado</th>
                <th>Estado de promoción</th>
                <th>Eliminar</th>
            </thead>
            <tbody>
                @foreach ($promotionDetails as $promotionDetail)
                    <tr>
                        <td>
                            {{ $promotionDetail->product->name }}
                        </td>
                        <td>
                            {{ $promotionDetail->giftProduct->name }}
                        </td>
                        <td>
                            <button wire:click="changeStatus({{ $promotionDetail->product->id }})" class="btn @if($promotionDetail->status) btn-danger @else btn-primary @endif">@if($promotionDetail->status) Desactivar @else Activar @endif</button>
                        </td>
                        <td> 
                            @can('Eliminar promociones')
                                <button wire:click="deletePromotion({{ $promotionDetail->product->id }})" class="btn btn-danger"><i class="fas fa-trash"></i></button>
                            @endcan
                        </td>
                    </tr>
                @endforeach  
            </tbody>
        </table>
    </div>
 

    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('backlink', 'promotions');
        })
    </script>
</div>
