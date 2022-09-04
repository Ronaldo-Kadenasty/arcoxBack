<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">AGREGAR PRODUCTO</h1>
    </div>
    <form wire:submit.prevent="save" class="row col-12 d-flex justify-content-start" enctype="multipart/form-data">
        <div class="col-12 col-md-6">
            <label for="category">Categoría</label>
            <select wire:model="category_id" class="@error('category_id') is-invalid @enderror form-control">
                <option value="" selected>Seleccione una opcion</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-6">
            <label for="name">Nombre</label>
            <input wire:model="name" type="text" class="@error('name') is-invalid @enderror form-control" placeholder="Nombre de producto">
            @error('name')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12">
            <label for="description">Descripción</label>
            <textarea wire:model="description" class="@error('description') is-invalid @enderror form-control" placeholder="Detalle del producto"></textarea>
            @error('description')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-3">
            <label for="stock">Cantidad</label>
            <input wire:model="stock" type="number" class="@error('stock') is-invalid @enderror form-control" placeholder="Cantidad de producto">
            @error('stock')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-3">
            <label for="barcode">Código de barras</label>
            <input wire:model="barcode" type="text" class="@error('barcode') is-invalid @enderror form-control" placeholder="Código de barras">
            @error('barcode')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-3">
            <label for="net_cost">Costo neto</label>
            <input wire:model="net_cost" type="number" class="@error('net_cost') is-invalid @enderror form-control" placeholder="Costo neto del producto">
            @error('net_cost')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-3">
            <label for="price">Precio</label>
            <input wire:model="price" type="number" class="@error('price') is-invalid @enderror form-control" placeholder="Precio de producto">
            @error('price')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-3">
            <label for="provider_id">Proveedor</label>
            <select wire:model="provider_id" class="@error('provider_id') is-invalid @enderror form-control">
                <option value="" selected>Selecciona un proveedor</option>
                @foreach ($providers as $provider)
                    <option value="{{ $provider->id }}">{{ $provider->name }}</option>
                @endforeach
            </select>
            @error('provider_id')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
       
        <div class="col-12 col-md-3">
            <label for="image">Imagen</label>
            <input type="file" wire:model="image" class="@error('image') is-invalid @enderror form-control" accept="image/jpeg,.jpeg,image/jpg,.jpg,image/png,.png">
            @error('image')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
            <div wire:loading wire:target="image">Subiendo...</div>
        </div>
       
        <div class="col-12 d-flex justify-content-center mt-4">
            <button type="submit" wire:target="save, image" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
                <span wire:target="save" wire:loading.remove >Guardar</span>
                <div wire:target="save" wire:loading class="mx-auto">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </button>
        </div>
    </form>

    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('backlink', 'products');
        })
    </script>

</div>
