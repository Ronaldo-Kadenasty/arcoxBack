<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12 mb-3 text-center">
        <h2 class="mb-1 fw-bold">{{ $product->name }}</h2>
        <div class="text-muted small">
            Presentación: <strong>{{ $product->type }}</strong>@if ($product->type == 'Paquete' && $product->pieces_per_package) (c/{{ $product->pieces_per_package }})@endif
            <span class="mx-2">&middot;</span>
            Stock en Almacén: <strong>{{ $warehouseStock }} {{ $product->type == 'Paquete' ? 'paq.' : 'pzas' }}</strong>
            @if ($selectedUdvStock !== null)
                <span class="mx-2">&middot;</span>
                Stock en UDV seleccionada:
                <strong class="{{ $selectedUdvStock > 0 ? 'text-primary' : 'text-danger' }}">
                    {{ $selectedUdvStock }} {{ $product->type == 'Paquete' ? 'paq.' : 'pzas' }}
                </strong>
            @endif
        </div>
    </div>

    <form wire:submit.prevent="save" class="mb-4 row col-12 col-lg-8 g-3 d-flex justify-content-center">
        <div class="col-12 col-md-4">
            <label for="loss">Cantidad de Merma</label>
            <input id="loss" wire:model.defer="loss" type="number" min="1" class="@error('loss') is-invalid @enderror form-control" placeholder="Ej. 2">
            @error('loss')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-8">
            <label for="udv_id">Origen de la merma</label>
            <select id="udv_id" wire:model="udv_id" class="@error('udv_id') is-invalid @enderror form-control">
                <option value="">Almacén general (sin UDV)</option>
                @foreach ($udvs as $udv)
                    <option value="{{ $udv->id }}">{{ $udv->name }}</option>
                @endforeach
            </select>
            @error('udv_id')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12">
            <label for="concept">Detalles</label>
            <textarea id="concept" wire:model.defer="concept" class="@error('concept') is-invalid @enderror form-control" placeholder="Motivo o detalle de la merma"></textarea>
            @error('concept')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <div class="col-12 d-flex justify-content-center mt-3">
            <button type="submit" wire:target="save" wire:loading.attr="disabled" class="btn btn-primary p-2 col-12 col-md-4">
                <span wire:target="save" wire:loading.remove>Guardar merma</span>
                <div wire:target="save" wire:loading class="mx-auto">
                    <div class="spinner-border spinner-border-sm" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </button>
        </div>
    </form>

    <div class="col-12 mt-4">
        <h4 class="text-center fw-bold mb-2">Historial de mermas</h4>
    </div>
    <div class="table-responsive">
        <table class="table table-striped align-middle text-nowrap">
            <thead>
                <tr>
                    <th>Origen</th>
                    <th>Producto</th>
                    <th>Cantidad</th>
                    <th>Concepto</th>
                    <th>Fecha</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($losses as $item)
                    <tr>
                        <td>
                            @if ($item->udv)
                                <span class="badge bg-primary">{{ $item->udv->name }}</span>
                            @else
                                <span class="badge bg-light text-dark border">Almacén</span>
                            @endif
                        </td>
                        <td>{{ $product->name }}</td>
                        <td><strong>{{ $item->loss }}</strong></td>
                        <td class="text-wrap">{{ $item->concept }}</td>
                        <td>{{ $item->created_at }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-3">Sin mermas registradas para este producto.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        {{ $losses->links() }}
    </div>

    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('backlink', 'products');
        })
    </script>
</div>
