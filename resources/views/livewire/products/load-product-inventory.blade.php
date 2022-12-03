<div class="row d-flex justify-content-center align-items-top mt-4">
    <div class="row col-12 d-flex justify-content-center mb-4">
        <div class="col-12 col-md-4">
            <input id="codeLoadProductInventory" wire:keydown.enter.prevent="ScanCode(document.getElementById('codeLoadProductInventory').value, 'code')" type="text" class="form-control text-center" placeholder="Cargar producto">
        </div>
        <div class="col-12 col-md-4">
            <input id="nameLoadProductInventory" wire:keydown.enter.prevent="ScanCode(document.getElementById('nameLoadProductInventory').value, 'name')" class="form-control text-center" list="datalistLoadProducts" placeholder="Busca el nombre de un producto..." autocomplete="off">
            <datalist id="datalistLoadProducts">
                @foreach ($products as $product)
                    <option value="{{ $product->name }}">
                @endforeach
            </datalist>
        </div>
    </div>
    <div class="col-12 col-md-6">
        <label for="provider_id" >Elije el proveedor</label>
        <select wire:model="provider_id" class="@error('provider_id') is-invalid @enderror form-control">
            <option value="" selected>Selecciona un proveedor</option>
            @foreach ($providers as $provider )
                <option value="{{ $provider->id }}">{{ $provider->name }}</option>
            @endforeach
        </select>
        @error('provider_id')
            <span class="invalid-feedback" role="alert">
                <strong style="color:red!important">{{ $message }}</strong>
            </span>
        @enderror
    </div>
    <div class="col-12 col-md-6">
        <label for="bills" >Costo de Flete</label>
        <input wire:model="bills" type="number" class="@error('bills') is-invalid @enderror form-control">
        @error('bills')
            <span class="invalid-feedback" role="alert">
                <strong style="color:red!important">{{ $message }}</strong>
            </span>
        @enderror
    </div>
    <div class="my-2"></div>
    <div class="col-12 col-md-9">
        <div class="card col-12">
            <div class="card-body col-12">
                @if ($itemsQuantity > 0)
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
                                                    <img src="{{ asset($item->attributes->image) }}" alt="producto" height="50" width="50" class="rounded"/>
                                                </span>
                                            @endif
                                        </td>
                                        <td>{{ $item->name }}</td>
                                        <td width="100px">
                                            <input type="number" id="netCost{{ $item->id }}" wire:change="updatePrice({{ $item->id }}, document.getElementById('netCost'+{{ $item->id }}).value)"  value="{{ $item->price }}" class="form-control">
                                        </td>
                                        <td width="100px">
                                            <input type="number" id="load{{ $item->id }}" wire:change="updateQuantity({{ $item->id }}, {{ $item->price }}, document.getElementById('load'+{{ $item->id }}).value)" class="form-control" value="{{ $item->quantity }}">                          
                                        </td>
                                      
                                        <td>
                                            ${{ number_format(($item->price * $item->quantity), 2) }}
                                        </td>
                                        <td>
                                            <button class="btn btn-danger" wire:click="removeItem({{ $item->id }})"><i class="fas fa-trash"></i></button>
                                            <button class="btn btn-primary" wire:click="decreaseQuantity({{ $item->id }}, {{ $item->price }})"><i class="fas fa-minus"></i></button>
                                            <button class="btn btn-primary" wire:click="increaseQuantity({{ $item->id }}, {{ $item->price }})"><i class="fas fa-plus"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <h5 class="text-center text-muted">Agregar producto a la unidad</h5>
                @endif

                <div wire:loading.inline wire:target="loadInventory">
                    <h4 class="text-danger text-center">Cargando unidad...</h4>
                </div>
                
            </div>
        </div>

    </div>
   
    <div class="col-12 col-md-3">
        <div class="card col-12">
            <div class="card-body col-12">
                <h5 class="text-center mb-4">RESUMEN DE CARGA</h5>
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
                            <button onclick="loadProducts()" class="btn btn-dark">Cargar Almacen</button>
                            {{-- <button wire:click="loadInventory" class="btn btn-dark">Cargar Almacen</button> --}}
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>

        function foco(){
            document.getElementById("codeLoadProductInventory").focus();
        }

        document.addEventListener('livewire:load', function () {
            foco();
            Livewire.emit('backlink', 'products');
        })

        window.addEventListener('resetCodeLoadProductInventory', () => {
            document.querySelector('#codeLoadProductInventory').value = '';
            document.querySelector('#nameLoadProductInventory').value = '';
        });

        function loadProducts() {
            Swal.fire({
                    title: '¿Seguro que desea cargar los productos al almacén?',
                    showCancelButton: true,
                    confirmButtonText: 'Confirmar',
                }).then((result) => {
                if (result.isConfirmed) {
                   @this.loadInventory();
                }
            })
        }
    </script>

</div>


