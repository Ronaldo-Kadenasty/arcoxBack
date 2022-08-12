<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">AGREGAR 
            @if ($this->role == 'Administrator')
                ADMINISTRADOR
            @elseif($this->role == 'Client')
                CLIENTE
            @elseif($this->role == 'Seller')
                VENDEDOR
            @elseif($this->role == 'General Manager')
                GERENTE
            @endif
        </h1>
    </div>
    <form class="row col-12 d-flex justify-content-center">
        <div class="col-12 col-md-6">
            <label for="name">Nombre</label>
            <input wire:model="name" type="text" class="form-control" placeholder="Nombre">
        </div>
        <div class="col-12">
            <label for="address">Dirección</label>
           <textarea wire:model="address" class="form-control" placeholder="Dirección"></textarea>
        </div>
        <div class="col-12 col-md-4">
            <label for="phone">Telefono</label>
            <input wire:model="phone" type="number" class="form-control" placeholder="Telefono">
        </div>
        <div class="col-12 col-md-4">
            <label for="business">Nombre de la tienda</label>
            <input wire:model="business" type="text" class="form-control" placeholder="Nombre de la tienda">
        </div>
        <div class="col-12 col-md-4">
            <label for="email">Correo electronico</label>
            <input wire:model="email" type="email" class="form-control" placeholder="Correo electronico">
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
