<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">AGREGAR UNIDAD DE VENTA</h1>
    </div>
    <form class="row col-12 d-flex justify-content-start">
        <div class="col-12 col-md-6">
            <label for="seller_id">Vendedor</label>
            <select wire:model="seller_id" class="form-control">
                <option value="" selected>Seleccione una opcion</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-6">
            <label for="travel_route">Ruta</label>
            <input wire:model="travel_route" type="text" class="form-control" placeholder="Ruta de la unidad">
        </div>
        <div class="col-12 col-md-6">
            <label for="car_registration_number">No. de placas</label>
            <input wire:model="car_registration_number" type="text" class="form-control" placeholder="No. de placas">
        </div>
        <div class="col-12 d-flex justify-content-center mt-4">
            <button type="submit" wire:click="update" wire:target="update" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
                <span wire:target="update" wire:loading.remove >Actualizar</span>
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
            Livewire.emit('backlink', 'udvs');
        })
    </script>

</div>
