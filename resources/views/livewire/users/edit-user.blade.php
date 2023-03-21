<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">EDITAR 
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
    <form  wire:submit.prevent="update" class="row col-12 d-flex justify-content-center">
        <div class="col-12 col-md-12">
            <label for="name">Nombre</label>
            <input wire:model="name" type="text" class="@error('name') is-invalid @enderror form-control" placeholder="Nombre">
            @error('name')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12">
            <label for="address">Dirección</label>
           <textarea wire:model="address" class="@error('address') is-invalid @enderror form-control" placeholder="Dirección"></textarea>
           @error('address')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>
        <div class="col-12 col-md-4">
            <label for="phone">Telefono</label>
            <input wire:model="phone" type="number" class="@error('phone') is-invalid @enderror form-control" placeholder="Telefono">
            @error('phone')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>

        @if ($this->role == 'Client')
            <div class="col-12 col-md-4">
                <label for="business">Nombre de la tienda</label>
                <input wire:model="business" type="text" class="@error('business') is-invalid @enderror form-control" placeholder="Nombre de la tienda">
                @error('business')
                    <span class="invalid-feedback" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
        @endif
        
        <div class="col-12 col-md-4">
            <label for="email">Correo electronico</label>
            <input wire:model="email" type="email" class="@error('email') is-invalid @enderror form-control" placeholder="Correo electronico">
            @error('email')
                <span class="invalid-feedback" role="alert">
                    <strong style="color:red!important">{{ $message }}</strong>
                </span>
            @enderror
        </div>

        @if ($this->role != 'Client')
            <div class="col-12 col-md-4">
                <label for="password">Contraseña</label>
                <input wire:model="password" type="password" class="@error('password') is-invalid @enderror form-control" placeholder="Contraseña">
                @error('password')
                    <span class="invalid-feedback" role="alert">
                        <strong style="color:red!important">{{ $message }}</strong>
                    </span>
                @enderror
            </div>
        @endif
       
        <div class="col-12 d-flex justify-content-center mt-4">
            <button type="submit" wire:target="update" wire:loading.attr="disabled" class="btn btn-primary p-2 col-4">
                <span wire:target="update" wire:loading.remove >Actualizar</span>
                <div wire:target="update" wire:loading class="mx-auto">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </button>
        </div>
    </form>

</div>
