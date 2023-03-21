<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h3 class="text-center">
            <strong>{{ $type_promotion->code }} - {{ $type_promotion->description }}</strong> 
        </h3>
        <br>
        @if(!$dxc)
            <h6 class="text-center"> AGREGAR PRODUCTO PARTICIPANTES A LA PROMOCIÓN </h6>
        @endif
       
    </div>

    <div class="row col-12 d-flex justify-content-center">
        @if ($cxp)
            <div class="col-12 col-md-12 mb-4">
                <label for="amount" class="form-label">Cantidad de compra</label>
                <input wire:model="amount" type="number" class="@error('amount') is-invalid @enderror form-control" placeholder="">
                @error('amount')
                    <span class="invalid-feedback" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
        @endif

        @if ($cpxp)
            <div class="col-12 col-md-6 mb-4">
                <label for="total_items" class="form-label">Cantidad de articulos </label>
                <input wire:model="total_items" type="number" class="@error('total_items') is-invalid @enderror form-control" placeholder="">
                @error('total_items')
                    <span class="invalid-feedback" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
        
            <div class="col-12 col-md-6 mb-4">
                <label for="exampleDataList" class="form-label">Producto en promoción</label>
                <input wire:model.defer="product_id" class="@error('product_id') is-invalid @enderror form-control" list="datalistOptionsGiftProduct" id="exampleDataList" placeholder="Busca el nombre de un producto...">
                <datalist id="datalistOptionsGiftProduct">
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
        @endif
        @if(!$dxc)
            @foreach($inputs as $key => $value)
                <div class="col-12 col-md-8" wire:key="{{ $key }}">
                    <label for="exampleDataList" class="form-label">Producto a regalar </label>
                    <input wire:model.defer="gift_product_id.{{ $value }}" class="@error('gift_product_id.'.$value) is-invalid @enderror form-control" list="datalistOptions.{{ $value }}" id="exampleDataList.{{ $value }}" placeholder="Busca el nombre de un producto...">
                    <datalist id="datalistOptions.{{ $value }}">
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
                <div class="col-12 col-md-4 d-flex justify-content-start" style="display: flex!important; align-items: end!important;">
                    <button type="button" class="btn btn-danger" wire:click="remove({{$key}})"><i class="fas fa-trash"></i></button>
                </div>
            @endforeach
        
            <div class="col-12 d-flex justify-content-center mt-4">
                <button type="button" class="btn btn-success" wire:click="add({{$i}})">Agregar producto</button>
            </div>
        @else
            <label for="discount_percentage" class="form-label">Máximo porcentage de descuento </label>
            <input wire:model="discount_percentage" type="number" class="@error('discount_percentage') is-invalid @enderror form-control" placeholder="">
            @error('discount_percentage')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        @endif

        <div class="col-12 d-flex justify-content-center mt-4">
            <button type="button" wire:click="save" wire:target="save" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
                <span wire:target="save" wire:loading.remove >Guardar</span>
                <div wire:target="save" wire:loading class="mx-auto">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </button>
        </div>
    </div>
    @if(!$dxc)
        <hr class="my-4">

        <div class="col-12">
            <h3 class="text-center">
                <b>PRODUCTOS PARTICIPANTES</b>
            </h3>
        </div>

        
        <div class="table-responsive">
            <table class="table table-striped text-nowrap">
                <thead>
                    <th>Promoción</th>
                    <th>Producto regalado</th>
                    <th>Estado de promoción</th>
                    <th>Eliminar</th>
                </thead>
                <tbody>
                    @foreach ($promotionDetails as $promotionDetail)
                        <tr>
                            <td>
                                @if ($promotionDetail->promotion->code == 'CxP')
                                    Compra ${{ number_format($promotionDetail->amount,2) }}
                                @elseif ($promotionDetail->promotion->code == 'CPxP')
                                    Compra {{ $promotionDetail->total_items }} {{ $promotionDetail->product->name }}
                                @elseif ($promotionDetail->promotion->code == 'PxQR')
                                    Producto regalado por Qr, tickets de UDV
                                @endif
                            </td>
                            <td>
                                @if($promotionDetail->promotionProducts) 
                                    @foreach ($promotionDetail->promotionProducts as $item)
                                        {{ $item->product->name }} <br>
                                    @endforeach
                                @endif
                            </td>
                            <td>
                                <button wire:click="changeStatus({{ $promotionDetail->id }})" class="btn @if($promotionDetail->status) btn-danger @else btn-primary @endif">@if($promotionDetail->status) Desactivar @else Activar @endif</button>
                            </td>
                            <td> 
                                @can('Eliminar promociones')
                                    <button wire:click="deletePromotion({{ $promotionDetail->id }})" class="btn btn-danger"><i class="fas fa-trash"></i></button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach  
                </tbody>
            </table>
        </div>
    @endif

    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('backlink', 'promotions');
        })
    </script>
</div>
