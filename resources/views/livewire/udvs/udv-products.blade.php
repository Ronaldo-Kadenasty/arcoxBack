<div class="row d-flex justify-content-center align-items-top mt-4 px-0">
    <div class="row col-12 d-flex justify-content-center mb-4 px-0">
        <div class="col-12 col-md-4">
            <input id="codeUdv" wire:keydown.enter.prevent="ScanCode(document.getElementById('codeUdv').value, 'code')"
                type="text" class="form-control text-center" placeholder="Cargar producto">
        </div>
        <div class="col-12 col-md-4">
            <input id="nameUdvProducts"
                wire:keydown.enter.prevent="ScanCode(document.getElementById('nameUdvProducts').value, 'name')"
                class="form-control text-center" list="datalistLoadUdvs" placeholder="Busca el nombre de un producto..."
                autocomplete="off">
            <datalist id="datalistLoadUdvs">
                @foreach ($products as $product)
                <option value="{{ $product->name }}">
                    @endforeach
            </datalist>
        </div>
    </div>
    <div class="col-12 col-md-9 col-lg-10 px-0">
        <div class="card col-12">
            <div class="card-body col-12">
                <div class="col-12 my-1">
                    <input wire:model="search" type="text" class="form-control" placeholder="Buscar producto">
                </div>
                @if ($itemsQuantity > 0)
                <div class="table-responsive">
                    <table class="table table-striped text-nowrap">
                        <thead>
                            <tr>
                                <th></th>
                                <th>Nombre</th>
                                <th>Precio</th>
                                <th>Cant.</th>
                                <th>Max. Stock</th>
                                <th>Importe</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($cart as $item)
                            <tr>
                                <td>
                                    @if (!empty($item['image']))
                                    <span>
                                        <img src="{{ asset($item['image']) }}" alt="producto" height="50"
                                            width="50" loading="lazy" class="rounded" />
                                    </span>
                                    @endif
                                </td>
                                <td>
                                    <small>{{ $item['name'] }}</small>
                                    @if ($item['to_load'] > 0)
                                        <span class="badge bg-success ms-1">+{{ $item['to_load'] }}</span>
                                    @endif
                                </td>
                                <td><small>${{ number_format($item['price'], 2) }}</small></td>
                                <td width="100px">
                                    <input type="number" id="udv{{ $item['product_id'] }}"
                                        wire:change="updateQuantity({{ $item['product_id'] }}, document.getElementById('udv'+{{ $item['product_id'] }}).value)"
                                        class="form-control" value="{{ $item['quantity'] }}" data-bs-toggle="tooltip" data-bs-placement="top" title="Presiona la tecla enter despues de modificar el valor para validar el cambio">
                                </td>
                                <td width="100px">
                                    <input type="number" id="udvStock{{ $item['product_id'] }}"
                                        wire:change="updateMaxStock({{ $item['product_id'] }}, document.getElementById('udvStock'+{{ $item['product_id'] }}).value)"
                                        value="{{ $item['udv_max_stock'] }}" class="form-control" data-bs-toggle="tooltip" data-bs-placement="top" title="Presiona la tecla enter despues de modificar el valor para validar el cambio">
                                </td>
                                <td>
                                   <small> ${{ number_format(($item['price'] * $item['quantity']), 2) }}</small>
                                </td>
                                <td>
                                    <button class="btn btn-danger" wire:click="removeItem({{ $item['product_id'] }})"><i
                                            class="fas fa-trash"></i></button>
                                    <button class="btn btn-primary" wire:click="decreaseQuantity({{ $item['product_id'] }})"><i
                                            class="fas fa-minus"></i></button>
                                    <button class="btn btn-primary" wire:click="increaseQuantity({{ $item['product_id'] }})"><i
                                            class="fas fa-plus"></i></button>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <h5 class="text-center text-muted">Agregar producto a la unidad</h5>
                @endif

                <div wire:loading.inline wire:target="loadUdv">
                    <h4 class="text-danger text-center">Cargando unidad...</h4>
                </div>

            </div>
        </div>

    </div>

    <div class="col-12 col-md-3 col-lg-2">
        <div class="card col-12">
            <div class="card-body col-12">

                <h6 class="text-center mb-4">RESUMEN DE STOCK</h6>
                <div class="col-12">
                    <h6><b>TOTAL:</b> ${{ number_format($total,2) }}</h6>
                </div>
                <div class="col-12">
                    <h6><b>Articulos:</b> {{ $itemsQuantity }}</h6>
                    @if ($pendingToLoad > 0)
                        <h6><b class="text-success">Por cargar:</b> +{{ $pendingToLoad }}</h6>
                    @endif
                </div>
                <div class="row justify-content-between mt-4">
                    <div class="col-12 col-lg-6">
                        @if ($itemsQuantity > 0)
                        <button wire:click="clearCart()" wire:loading.attr="disabled" class="btn btn-dark"><small>Cancelar
                            carga</small></button>
                        @endif
                    </div>
                    <div class="col-12 col-lg-6">
                        @if ($pendingToLoad > 0)
                        <button onclick="loadUdv()" wire:loading.attr="disabled" class="btn btn-dark"><small>Cargar
                            unidad</small></button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function foco(){
            document.getElementById("codeUdv").focus();
        }

        document.addEventListener('livewire:load', function () {
            foco();
            Livewire.emit('backlink', 'udvs');
        })

        window.addEventListener('resetCodeUdvInput', () => {
            console.log('reset Input codeUdv');
            document.querySelector('#codeUdv').value = '';
            document.querySelector('#nameUdvProducts').value = '';
        });

        function loadUdv() {
            Swal.fire({
                    title: '¿Seguro que desea cargar los productos en la UDV?',
                    showCancelButton: true,
                    confirmButtonText: 'Confirmar',
                }).then((result) => {
                if (result.isConfirmed) {
                   @this.loadUdv();
                }
            })
        }
    </script>

</div>
