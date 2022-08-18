
<div class="card col-12">
    <div class="card-body col-12">
        <div class="col-12 col-lg-4">
            <label for="phone">Buscar cliente</label>
            <input wire:model="phone" type="text" class="form-control" placeholder="Buscar cliente por telefono">
        </div>
        <div class="col-12 mt-4">
            <hr>
            @if ($phone)
                @if ($client == null)
                    No se encontraron resultados       
                @else
                    Nombre del cliente: {{ $client->name }} <br>
                    Telefono: {{ $client->phone }}
                @endif
            @endif
        </div>
    </div>
</div>
