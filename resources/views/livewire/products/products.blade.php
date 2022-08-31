<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">ALMACÉN</h1>
    </div>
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
        <div class="col-auto d-flex align-items-end">
            <a href="{{ route('add-product') }}" class="btn btn-primary">Crear<i class="fas fa-plus"></i></a>
        </div>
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
                <th>Mermas totales</th>
                <th>Editar</th>
                <th>Mermas</th>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr>
                        <td>
                            <img class="img-thumbnail" width="100" height="100" src="{{ asset($product->image) }}" alt="">
                        </td>
                        <td>{{ $product->category->name }}</td>
                        <td>{{ $product->name }}</td>
                        <td class="text-wrap">{{ $product->description }}</td>
                        <td>{{ $product->stock }}</td>
                        <td>{{ $product->barcode }}</td>
                        <td>{{ $product->net_cost }}</td>
                        <td>{{ $product->price }}</td>
                        <td>{{ $product->losses->sum('loss') }}</td>
                        <td> <a href="{{ route('edit-product', $product->id) }}" class="btn btn-primary"><i class="fas fa-edit"></i></a></td>
                        <td> <a href="{{ route('losses', $product->id) }}" class="btn btn-primary">Ver</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $products->links() }}
    </div>

</div>
