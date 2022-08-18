<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">AGREGAR PRODUCTO</h1>
    </div>
    <form class="row col-12 d-flex justify-content-center">
        <div class="col-12 col-md-6">
            <label for="category">Categoría</label>
            <select wire:model="category_id" class="form-control">
                <option value="" selected>Seleccione una opcion</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-6">
            <label for="name">Nombre</label>
            <input wire:model="name" type="text" class="form-control" placeholder="Nombre de producto">
        </div>
        <div class="col-12">
            <label for="description">Descrpción</label>
           <textarea wire:model="description" class="form-control" placeholder="Detalle del producto"></textarea>
        </div>
        <div class="col-12 col-md-3">
            <label for="stock">Cantidad</label>
            <input wire:model="stock" type="number" class="form-control" placeholder="Cantidad de producto">
        </div>
        <div class="col-12 col-md-3">
            <label for="barcode">Codigo de barras</label>
            <input wire:model="barcode" type="text" class="form-control" placeholder="Codigo de barras">
        </div>
        <div class="col-12 col-md-3">
            <label for="net_cost">Costo neto</label>
            <input wire:model="net_cost" type="number" class="form-control" placeholder="Costo neto del producto">
        </div>
        <div class="col-12 col-md-3">
            <label for="price">Precio</label>
            <input wire:model="price" type="number" class="form-control" placeholder="Precio de producto">
        </div>
       
        <div class="col-12 d-flex justify-content-center mt-4">
            <button type="submit" wire:click="save" wire:target="save" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
                <span wire:target="save" wire:loading.remove >Guardar</span>
                <div wire:target="save" wire:loading class="mx-auto">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </button>
        </div>
    </form>

</div>
