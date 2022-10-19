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
     
        <div class="col-12 col-md-4">
            <label for="barcode">Código de barras</label>
            <input wire:model="barcode" type="text" class="@error('barcode') is-invalid @enderror form-control" placeholder="Código de barras">
            @error('barcode')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-4">
            <label for="image">Imagen</label>
            <input type="file" wire:model="image" class="@error('image') is-invalid @enderror form-control" accept="image/jpeg,.jpeg,image/jpg,.jpg,image/png,.png">
            @error('image')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
            <div wire:loading wire:target="image">Subiendo...</div>
        </div>
        <div class="col-12 col-md-4">
            <label for="type">Tipo de producto</label>
            <select wire:model="type" class="@error('type') is-invalid @enderror form-control">
                <option value="" selected>Selecciona el tipo de producto</option>
                <option value="package">Paquete</option>
                <option value="piece">Pieza</option>
            </select>
            @error('type')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        {{-- @if ($type)
            <div class="col-12 col-md-3">
                <label for="stock">
                    @if ($type == 'piece')
                        Cantidad de piezas
                    @else
                        Cantidad de paquetes
                    @endif
                </label>
                <input wire:model="stock" type="number" class="@error('stock') is-invalid @enderror form-control" placeholder="Cantidad de producto">
                @error('stock')
                    <span class="invalid-feedback" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
        @endif --}}
       
      
        @if ($type == 'package')
            <div class="col-12 col-md-4">
                <label for="productDataList" class="form-label">Elige la pieza del paquete</label>
                <input wire:model.defer="piece" class="@error('piece') is-invalid @enderror form-control" list="datalistOptions" id="productDataList" placeholder="Busca el nombre de un producto...">
                <datalist id="datalistOptions">
                    @foreach ($products as $product)
                        <option value="{{ $product->name }}">
                    @endforeach
                </datalist>
                @error('piece')
                    <span class="invalid-feedback" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
            <div class="col-12 col-md-4">
                <label for="pieces_per_package">Piezas por paquete</label>
                <input wire:model="pieces_per_package" type="number" class="@error('pieces_per_package') is-invalid @enderror form-control" placeholder="Piezas por paquete">
                @error('pieces_per_package')
                    <span class="invalid-feedback" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
        @endif
   
       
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
