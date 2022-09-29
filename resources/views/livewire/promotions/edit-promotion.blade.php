<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">
            AGREGAR PRODUCTO PARTICIPANTES A LA PROMOCIÓN
        </h1>
    </div>
    <form wire:submit.prevent="save" class="row col-12 d-flex justify-content-start">
        <div class="col-12 col-md-8">
            <label for="exampleDataList" class="form-label">Producto</label>
            <input wire:model.defer="product_id" class="@error('product_id') is-invalid @enderror form-control" list="datalistOptions" id="exampleDataList" placeholder="Busca el nombre de un producto...">
            <datalist id="datalistOptions">
                @foreach ($products as $product)
                    <option value="{{ $product->name }}">
                @endforeach
            </datalist>
            @error('product_id')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <div class="col-12 col-md-4 d-flex justify-content-center mt-4">
            <button  wire:target="save" wire:loading.attr="disabled" class="btn btn-primary p-2 col-12">
                <span wire:target="save" wire:loading.remove >Agregar</span>
                <div wire:target="save" wire:loading class="mx-auto">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </button>
        </div>
    </form>
    <hr class="my-4">

    <div class="col-12">
        <h1 class="text-center">
            PRODUCTOS DE LA PROMOCIÓN
        </h1>
    </div
    >
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Producto</th>
                <th>Descripción</th>
                <th>Eliminar</th>
            </thead>
            <tbody>
                @foreach ($promotionDetails as $promotionDetail)
                    <tr>
                        <td>
                            {{ $promotionDetail->product->name }}
                        </td>
                        <td>
                            {{ $promotionDetail->product->description }}
                        </td>
                        <td> 
                            @can('Eliminar promociones')
                                <button wire:click="remove({{ $promotionDetail->product->id }})" class="btn btn-danger"><i class="fas fa-trash"></i></button>
                            @endcan
                        </td>
                    </tr>
                @endforeach  
            </tbody>
        </table>
    </div>
 

    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('backlink', 'promotions');
        })
    </script>
</div>
