
<div class="card col-12">
    <div class="row card-body col-12">
        <div class="col-12 col-lg-9">
            <label for="phone">Buscar cliente (teléfono)</label>
            <input wire:model="phone" type="number" class="form-control" placeholder="Buscar cliente por telefono">
        </div>
        <div class="col-12 col-lg-3" style="display: flex!important; align-items: end!important;">
            <button class="btn btn-primary btn-block" wire:click="getClient" @if($phone == null) disabled @endif >Buscar</button>
        </div>

        <div class="col-12 mt-4">
            <div class="col-12 col-lg-9">
                <label for="phone">Cliente @if ($client == null && $phone == null) Anonimo @endif</label>
                <input wire:model="name" type="text" class="form-control" placeholder="Nombre">
            </div>
            @if ($client != null && $phone != null)
                <div class="col-12 col-lg-9">
                    <label for="phone">Telefono</label>
                    <input wire:model="phone" type="text" class="form-control" disabled>
                </div>
            @endif
        </div>
    </div>
</div>
