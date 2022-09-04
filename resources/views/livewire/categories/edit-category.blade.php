<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">EDITAR CATEGORÍA</h1>
    </div>
    <form wire:submit.prevent="update" class="row col-12 d-flex justify-content-center" enctype="multipart/form-data">
        <div class="col-12 col-md-8">
            <label for="name">Nombre</label>
            <input wire:model="name" type="text" class="@error('name') is-invalid @enderror form-control" placeholder="Nombre de la categoría">
            @error('name')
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
        <div class="col-12">
            <label for="description">Descripción</label>
            <textarea wire:model="description" class="@error('description') is-invalid @enderror form-control" placeholder="Detalle de la categoría"></textarea>
            @error('description')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
    
       
        <div class="col-12 d-flex justify-content-center mt-4">
            <button type="submit" wire:target="update, image" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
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
            Livewire.emit('backlink', 'categories');
        })
    </script>

</div>
