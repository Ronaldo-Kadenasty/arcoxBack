<div class="row d-flex justify-content-center align-items-center">
    <form class="row g-3">
        <div class="col-auto">
            <label for="product">Buscar por producto</label>
            <input wire:model="product" type="text" class="form-control" placeholder="Nombre de producto">
        </div>
        <div class="col-auto">
            <label for="category">Buscar por categoría</label>
            <select wire:model="category_id" class="form-control">
                <option value="" selected>Seleccione una opcion</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto d-flex align-items-end">
            <button type="button" wire:click="resetFilters" class="btn btn-dark">Resetear filtros</button>
        </div>
        @can('Crear productos')
            <div class="col-auto d-flex align-items-end">
                <a href="{{ route('add-product') }}" class="btn btn-primary">Crear producto</a>
            </div>
        @endcan
        @can('Crear productos')
            <div class="col-auto d-flex align-items-end">
                <a href="{{ route('load-product-inventory') }}" class="btn btn-primary">Cargar Inventario</a>
            </div>
        @endcan
        @can('Historial de carga')
            <div class="col-auto d-flex align-items-end">
                <a href="{{ route('cargo-details', 'general') }}" class="btn btn-primary">Historial de carga</a>
            </div>
        @endcan
    </form>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Foto</th>
                <th>Categoría</th>
                <th>Producto</th>
                <th>Descripción</th>
                <th>Cantidad</th>
                <th>Código de Barra</th>
                <th>Costo neto</th>
                <th>Precio</th>
                <th>Proveedor</th>
                <th>Mermas totales</th>
                <th>Editar</th>
                <th>Mermas</th>
                <th>Eliminar producto</th>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr>
                        <td>
                            <img class="img-thumbnail" width="100" height="100" src="{{ asset($product->image) }}" alt="{{ $product->name }}" loading="lazy">
                        </td>
                        <td>{{ $product->category->name }}</td>
                        <td>
                            <b>{{ $product->type }}
                                @if ($product->type == 'Paquete')
                                    {{ $product->pieces_per_package }} Piezas
                                @endif
                            </b>
                            <br>
                            {{ $product->name }}
                        </td>
                        <td class="text-wrap">{{ $product->description }}</td>
                        <td>
                            @if ($product->type == 'Paquete')
                                {{ $product->total_package }}
                            @else
                                {{ $product->stock }}
                            @endif
                        </td>
                        <td>{{ $product->barcode }}</td>
                        <td>{{ $product->net_cost }}</td>
                        <td>{{ $product->price }}</td>
                        <td>
                            @if ($product->provider)
                                <b>{{ $product->provider->name }}</b> <br>
                                ${{ number_format($product->last_price, 2) }}
                            @endif
                        </td>
                        <td>{{ $product->losses->sum('loss') }}</td>
                        <td>
                            @can('Editar productos')
                            <a href="{{ route('edit-product', $product->id) }}" class="btn btn-primary"><i class="fas fa-edit"></i></a>
                            @endcan
                        </td>
                        <td>
                            @can('Agregar mermas')
                            <a href="{{ route('losses', $product->id) }}" class="btn btn-primary">Ver</a>
                            @endcan
                        </td>
                        <td>
                            @can('Eliminar productos')
                            <button onclick="deleteProduct({{ \Illuminate\Support\Js::from($product->name) }}, {{ $product->id }})" class="btn btn-danger">Eliminar</button>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $products->links() }}
    </div>

    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('changeLabel', 'images/BARRAALMACEN.svg');
        });

        function deleteProduct(productName, productId) {
            console.log(productName, productId);

            Swal.fire({
                title: `¿Desea eliminar el producto: ${productName}?`,
                html: '<span class="text-danger">El producto se eliminará del <b>almacén</b><br>y de las <b>UDVs</b>.<br>Por favor, revisa que no haya existencias antes de proceder con la eliminación.</span>',
                showCancelButton: true,
                confirmButtonText: 'Confirmar eliminación',
                cancelButtonText: 'Cancelar eliminación',
            }).then((result) => {
                if (result.isConfirmed) {
                    @this.deleteProduct(productId);
                }
            });
        }

    </script>

</div>
