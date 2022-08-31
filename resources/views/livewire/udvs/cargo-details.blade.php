<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">HISTORIAL DE CARGAMENTO DE LA UNIDAD <b>{{ $udv->name }}</b></h1>
    </div>
    <form class="row g-3">
        <div class="col-auto">
            <label for="date">Buscar por dia</label>
            <input wire:model="date" type="date" class="form-control" placeholder="Fecha Inicial">
        </div>
        <div class="col-auto d-flex align-items-end">
            <button type="button" wire:click="resetFilters" class="btn btn-dark">Resetear filtros</button>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Producto</th>
                <th>Descripción</th>
                <th>Cantidad</th>
                <th>Total</th>
                <th>Fecha de carga</th>
            </thead>
            <tbody>
                @foreach ($cargoDetails as $item)
                    <tr>
                        <td>{{ $item->product->name }}</td>
                        <td>{{ $item->product->description }}</td>
                        <td>{{ $item->items }}</td>
                        <td>{{ $item->total }}</td>
                        <td>{{ $item->created_at }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $cargoDetails->links() }}
    </div>

    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('backlink', 'udvs');
        })
    </script>
    
</div>
