<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">
            AGREGAR PROMOCIÓN
        </h1>
    </div>
    <form wire:submit.prevent="save" class="row col-12 d-flex justify-content-start">
        <div class="col-12 col-md-12">
            <label for="name">Nombre de la promoción</label>
            <input type="text" wire:model="name" class="@error('name') is-invalid @enderror form-control">
            @error('name')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-12">
            <label for="description">Descripción</label>
            <textarea wire:model="description" class="@error('description') is-invalid @enderror form-control"></textarea>
            @error('description')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-4">
            <label for="activate_by_date">Promoción por fecha</label>
            <select wire:model="activate_by_date" class="@error('activate_by_date') is-invalid @enderror form-control">
                <option value="">Selecciona una opción</option>
                <option value="0">No</option>
                <option value="1">Si</option>
            </select>
            @error('activate_by_date')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-4">
            <label for="from">Inicio de promoción</label>
            <input @if(!$activate_by_date) disabled @endif type="date" wire:model="from" class="@error('from') is-invalid @enderror form-control">
            @error('from')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-4">
            <label for="to">Fin de promoción</label>
            <input @if(!$activate_by_date) disabled @endif type="date" wire:model="to" class="@error('to') is-invalid @enderror form-control">
            @error('to')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <hr class="my-3">
       
        <div class="col-12 d-flex justify-content-center mt-4">
            <button wire:target="save" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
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
            Livewire.emit('backlink', 'promotions');
        })
    </script>
</div>
