
<div class="card col-12">
    <div class="row card-body col-12">
        <div class="col-12 col-lg-9">
            <label for="phone">Buscar cliente</label>
            <input wire:model="phone" type="number" class="form-control" placeholder="Buscar cliente por telefono">
        </div>
        <div class="col-12 col-lg-3" style="display: flex!important; align-items: end!important;">
            <button class="btn btn-primary btn-block" wire:click="getClient" @if($phone == null) disabled @endif >Buscar</button>
        </div>

        <div class="col-12 mt-4">
            @if ($client != null && $phone != null)
                Nombre del cliente: <b>{{ $client->name }}</b> <br>
                Telefono: <b>{{ $client->phone }} </b>
            @endif

            @if ($client == null && $phone != null)
                Cliente no encontrado
            @endif

            {{-- @if ($client != null && $phone == null)
               Sin cliente
            @endif --}}
        </div>
    </div>
</div>
