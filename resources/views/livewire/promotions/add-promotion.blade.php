<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">
            AGREGAR PROMOCIÓN
        </h1>
    </div>
    <form wire:submit.prevent="save" class="row col-12 d-flex justify-content-start">
        <div class="col-12 col-md-12">
            <label for="code">Selecciona el tipo de promoción</label>
            <select wire:model="code" class="@error('code') is-invalid @enderror form-control">
                <option value="">Selecciona una opción</option>
                @foreach ($promotion_types as $type => $key)
                    <option value="{{ $type }}">{{ $key }}</option>
                @endforeach
            </select>
            @error('code')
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
