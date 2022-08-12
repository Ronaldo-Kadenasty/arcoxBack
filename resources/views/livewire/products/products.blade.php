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
            <label for="category">Buscar por categoria</label>
            <select wire:model="category_id" class="form-control">
                <option value="" selected>Seleccione una opcion</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto d-flex align-items-end">
            <button type="button" wire:click="resetFilters" class="btn btn-primary">Resetear filtros</button>
        </div>
        <div class="col-auto d-flex align-items-end">
            <a href="{{ route('add-product') }}" class="btn btn-primary">Agregar producto</a>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Categoría</th>
                <th>Producto</th>
                <th>Descripción</th>
                <th>Cantidad</th>
                <th>Codigo de Barra</th>
                <th>Costo neto</th>
                <th>Precio</th>
                <th>Editar</th>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr>
                        <td>{{ $product->category->name }}</td>
                        <td>{{ $product->name }}</td>
                        <td class="text-wrap">{{ $product->description }}</td>
                        <td>{{ $product->stock }}</td>
                        <td>
                            {{-- <div class="mb-3">{!! DNS2D::getBarcodeHTML('4445645656', 'QRCODE') !!}</div>
                            <div class="mb-3">{!! DNS1D::getBarcodeHTML('4445645656', 'PHARMA') !!}</div>
                            <div class="mb-3">{!! DNS1D::getBarcodeHTML('4445645656', 'PHARMA2T') !!}</div> --}}
                            {{-- <div class="mb-3">{!! DNS1D::getBarcodeHTML('4445645656', 'CODABAR') !!}</div> --}}
                            {{-- <div class="mb-3">{!! DNS1D::getBarcodeHTML('4445645656', 'KIX') !!}</div> --}}
                            {{-- <div class="mb-3">{!! DNS1D::getBarcodeHTML('4445645656', 'RMS4CC') !!}</div> --}}
                            {!! DNS1D::getBarcodeHTML($product->barcode, 'UPCA') !!}  
                        </td>
                        <td>{{ $product->net_cost }}</td>
                        <td>{{ $product->price }}</td>
                        <td> <a href="{{ route('edit-product', $product->id) }}" class="btn btn-primary">Editar producto</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $products->links() }}
    </div>

</div>
