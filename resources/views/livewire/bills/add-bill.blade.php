<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">
            {{-- @if ($udv_id == null)
                REGISTROS DE GASTOS DEL ALMACEN
            @else
                REGISTRO DE GASTOS DE LA UNIDAD <b>{{ $this->udv->name }}</b>
            @endif --}}
        </h1>
    </div>
    <form wire:submit.prevent="save" class="row col-12 d-flex justify-content-center">
        @foreach($inputs as $key => $value)
            <div class="col-12 col-md-8">
                <label for="concept">Concepto</label>
                <input wire:model="concept.{{ $value }}" type="text" class="@error('concept.'.$value) is-invalid @enderror form-control" placeholder="Concepto del costo">
                @error('concept.'.$value)
                    <span class="invalid-feedback" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
            <div class="col-12 col-md-4">
                <label for="amount">Costo</label>
                <input wire:model="amount.{{ $value }}" type="number" class="@error('amount.'.$value) is-invalid @enderror form-control" placeholder="Costo">
                @error('amount.'.$value)
                    <span class="invalid-feedback" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
            <div class="col-12">
                <label for="description">Descripción</label>
                <textarea wire:model="description.{{ $value }}" class="@error('description.'.$value) is-invalid @enderror form-control" placeholder="Detalle del costo"></textarea>
                @error('description.'.$value)
                    <span class="invalid-feedback" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
            <div class="col-12 col-12 d-flex justify-content-center mt-2">
                <button class="btn btn-danger" wire:click.prevent="remove({{$key}})">Remover gasto</button>
            </div>
            <hr class="my-3">
        @endforeach
        
        <div class="col-12 d-flex justify-content-center">
            <button class="btn btn-success" wire:click.prevent="add({{$i}})">Agregar gasto</button>
        </div>
        
  
       
        <div class="col-12 d-flex justify-content-center mt-4">
            <button type="submit" wire:target="save, image" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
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
            Livewire.emit('backlink', 'bills');
        })
    </script>
</div>
