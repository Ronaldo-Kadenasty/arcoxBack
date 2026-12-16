<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12 mb-2">
        <h1 class="text-center mb-1">EDITAR PRODUCTO</h1>
        <p class="text-center text-muted small mb-0">
            Presentación: <strong>{{ $product->type }}</strong>@if ($product->type == 'Paquete' && $product->pieces_per_package) ({{ $product->pieces_per_package }} piezas por paquete)@endif
        </p>
    </div>

    <form wire:submit.prevent="update" class="row col-12 d-flex justify-content-start g-3" enctype="multipart/form-data">
        <div class="col-12 col-md-6">
            <label for="category">Categoría</label>
            <select wire:model="category_id" class="@error('category_id') is-invalid @enderror form-control">
                <option value="">Seleccione una opción</option>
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
            <label for="stock">Cantidad (piezas en almacén)</label>
            <input wire:model="stock" type="number" min="0" class="@error('stock') is-invalid @enderror form-control" placeholder="Piezas en almacén">
            @if ($equivalentPackages !== null)
                <small class="text-muted d-block mt-1">
                    Equivale a <strong>{{ $equivalentPackages }} paquete(s)</strong> de {{ $product->pieces_per_package }} pzas.
                </small>
            @endif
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
            <label for="net_cost">Costo neto ($)</label>
            <input wire:model="net_cost" type="number" step="0.01" class="form-control" placeholder="Costo neto del producto" disabled>
        </div>
        <div class="col-12 col-md-3">
            <label for="price">Precio ($)</label>
            <input wire:model="price" type="number" min="0" step="0.01" class="@error('price') is-invalid @enderror form-control" placeholder="Precio de producto">
            @if ($suggestedPrice !== null)
                <small class="text-muted d-block mt-1">
                    Sugerido (costo + {{ $profit_percentage }}%): <strong>${{ number_format($suggestedPrice, 2) }}</strong>
                </small>
            @endif
            @error('price')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <div class="col-12 col-md-4">
            <label for="profit_percentage">Porcentaje de ganancia (%)</label>
            <input wire:model="profit_percentage" type="number" min="0" step="0.01" class="@error('profit_percentage') is-invalid @enderror form-control" placeholder="Ej. 20">
            @error('profit_percentage')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-5">
            <label for="image">Imagen</label>
            <div class="d-flex align-items-center gap-3">
                @if (!empty($tempImg))
                    <img src="{{ asset($tempImg) }}" alt="{{ $name }}" width="56" height="56" class="rounded border flex-shrink-0" style="object-fit: cover;">
                @endif
                <div class="flex-grow-1">
                    <input type="file" wire:model="image" class="@error('image') is-invalid @enderror form-control" accept="image/jpeg,.jpeg,image/jpg,.jpg,image/png,.png">
                    <div wire:loading wire:target="image" class="small text-muted mt-1">Subiendo imagen...</div>
                </div>
            </div>
            @error('image')
                <span class="invalid-feedback d-block" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <div class="col-12 d-flex justify-content-center mt-4">
            <button type="submit" wire:target="update, image" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
                <span wire:target="update" wire:loading.remove>Actualizar</span>
                <div wire:target="update" wire:loading class="mx-auto">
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
