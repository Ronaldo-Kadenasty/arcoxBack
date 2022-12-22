

<div class="card col-12">
    <div class="row card-body col-12">

        <div class="col-12 mt-4">

            <div class="table-responsive">
                <table class="table table-sm text-nowrap">
                    <thead>
                        <th>Tipo</th>
                        <th>Producto en promoción</th>
                        <th>Producto regalado</th>
                        <th></th>
                    </thead>
                    <tbody>

                        @foreach ($promotions as $detail)
                            <tr>
                                <td>{{ $detail->promotion->name }}</td>
                                <td>{{ $detail->product->name }}</td>
                                <td>
                                    @if ($detail->promotion->name == 'Producto regalado')
                                        {{ $detail->giftProduct->name }}
                                    @else
                                        {{ $detail->product->name }}
                                    @endif
                                </td>
                                <td>
                                    <button wire:click="addPromotion({{ $detail->id }})" class="btn btn-primary">Aplicar</button>
                                </td>
                            </tr>
                        @endforeach 

                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>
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
