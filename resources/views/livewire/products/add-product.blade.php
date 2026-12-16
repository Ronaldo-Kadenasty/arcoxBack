<div class="row d-flex justify-content-center align-items-center mt-4">
    <style>
        .addp-dropdown {
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            right: 0;
            z-index: 1050;
            max-height: 280px;
            overflow-y: auto;
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
        }
        .addp-item:hover {
            background-color: #f1f5f9;
        }
    </style>

    <div class="col-12">
        <h1 class="text-center">AGREGAR PRODUCTO</h1>
    </div>
    <form wire:submit.prevent="save" class="row col-12 d-flex justify-content-start g-3" enctype="multipart/form-data">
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
            <label for="type">Tipo de producto</label>
            <select wire:model="type" class="@error('type') is-invalid @enderror form-control">
                <option value="">Selecciona el tipo de producto</option>
                <option value="package">Paquete</option>
                <option value="piece">Pieza</option>
            </select>
            @error('type')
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

        @if ($type == 'package')
            <div class="col-12 col-md-6 position-relative">
                <label for="pieceSearchInput" class="form-label">Pieza vinculada (solo piezas sin paquete)</label>
                @if ($piece_id)
                    <div class="d-flex align-items-center justify-content-between border rounded px-3 py-2 bg-light">
                        <div>
                            <strong class="text-dark">{{ $piece }}</strong>
                            <span class="badge bg-success ms-1">Seleccionada</span>
                        </div>
                        <button type="button" wire:click="clearPiece" class="btn btn-outline-secondary btn-sm py-1 px-2">Cambiar</button>
                    </div>
                @else
                    <input id="pieceSearchInput"
                        wire:model.debounce.250ms="pieceSearch"
                        type="text"
                        class="@error('piece_id') is-invalid @enderror form-control"
                        placeholder="Buscar pieza disponible por nombre o código..."
                        autocomplete="off">

                    @if (trim($pieceSearch) !== '')
                    <div class="addp-dropdown">
                        @if ($pieceResults->count() > 0)
                            <div class="list-group list-group-flush">
                                @foreach ($pieceResults as $p)
                                    <button type="button"
                                        wire:key="piece-opt-{{ $p->id }}"
                                        wire:click="selectPiece({{ $p->id }})"
                                        class="list-group-item list-group-item-action d-flex justify-content-between align-items-center py-2 px-3 addp-item">
                                        <div class="text-start">
                                            <div class="fw-bold small text-dark">{{ $p->name }}</div>
                                            <div class="text-muted" style="font-size: 0.74rem;">{{ $p->barcode }}</div>
                                        </div>
                                        <span class="badge bg-light text-dark border">Stock: {{ (int) $p->stock }} pzas</span>
                                    </button>
                                @endforeach
                            </div>
                        @else
                            <div class="p-3 text-center text-muted small">
                                No se encontraron piezas disponibles (sin paquete) para &laquo;{{ $pieceSearch }}&raquo;.
                            </div>
                        @endif
                    </div>
                    @endif
                @endif
                @error('piece_id')
                    <span class="invalid-feedback d-block" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
            <div class="col-12 col-md-6">
                <label for="pieces_per_package">Piezas por paquete</label>
                <input wire:model="pieces_per_package" type="number" min="1" class="@error('pieces_per_package') is-invalid @enderror form-control" placeholder="Ej. 12">
                @error('pieces_per_package')
                    <span class="invalid-feedback" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
        @endif

        <div class="col-12 col-md-6">
            <label for="image">Imagen</label>
            <input type="file" wire:model="image" class="@error('image') is-invalid @enderror form-control" accept="image/jpeg,.jpeg,image/jpg,.jpg,image/png,.png">
            @error('image')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
            <div wire:loading wire:target="image" class="small text-muted mt-1">Subiendo imagen...</div>
        </div>

        <div class="col-12 d-flex justify-content-center mt-4">
            <button type="submit" wire:target="save, image" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
                <span wire:target="save" wire:loading.remove>Guardar</span>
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
