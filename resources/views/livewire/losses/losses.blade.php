<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">{{ $product->name }}</h1>
    </div>
    <form wire:submit.prevent="save" class="mb-4 row col-12 d-flex justify-content-center" enctype="multipart/form-data">
        <div class="col-12">
            <label for="loss">Cantidad de Merma</label>
            <input wire:model="loss" type="text" class="@error('loss') is-invalid @enderror form-control" placeholder="Cantidad de merma">
            @error('loss')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12">
            <label for="concept">Detalles</label>
            <textarea wire:model="concept" class="@error('concept') is-invalid @enderror form-control" placeholder="Detalle de la merma"></textarea>
            @error('concept')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12">
            <label for="udv_id">Unidad de venta (solo si la merma pertenece a una UDV)</label>
            <select wire:model="udv_id" class="@error('udv_id') is_invalid @enderror form-control">
                <option value="" selected>Selecciona una unidad de ventas</option>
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
  
       
        <div class="col-12 d-flex justify-content-center mt-4">
            <button type="submit" wire:target="save" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
                <span wire:target="save" wire:loading.remove >Guardar</span>
                <div wire:target="save" wire:loading class="mx-auto">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </button>
        </div>
    </form>
    <div class="col-12 mt-4">
        <h1 class="text-center">Historial de mermas</h1>
    </div>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>UDV</th>
                <th>Producto</th>
                <th>Cantidad</th>
                <th>Concepto</th>
                <th>Fecha</th>
            </thead>
            <tbody>
                @foreach ($losses as $loss)
                    <tr>
                        <td>
                            @if ($loss->udv)
                            {{ $loss->udv->name }}
                            @endif
                        </td>
                        <td>{{ $product->name }}</td>
                        <td>{{ $loss->loss }}</td>
                        <td>{{ $loss->concept }}</td>
                        <td>{{ $loss->created_at }}</td>
                    </tr>
                @endforeach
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
