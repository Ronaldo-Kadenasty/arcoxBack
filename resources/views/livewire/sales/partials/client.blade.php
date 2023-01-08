

<div class="card col-12">
    <div class="row card-body col-12">

        <div class="col-12">

            <div class="table-responsive">
                <table class="table table-sm mini-font-size">
                    <thead>
                        <th>Tipo</th>
                        <th>Producto en promoción</th>
                        <th>Producto regalado</th>
                        <th></th>
                    </thead>
                    <tbody>

                        @foreach ($promotions as $detail)
                            <tr>
                                <td><b>{{ $detail->promotion->code }}</b></td>
                                <td><b>{{ $detail->product->name }}</b></td>
                                <td>
                                    @foreach ($detail->promotionProducts as $item)
                                       <b>{{ $item->product->name }}</b> <br>
                                    @endforeach
                                </td>
                                <td>
                                    <button onclick="applyPromotion({{ $detail->id }})" class="btn btn-primary mini-font-size"><small>Aplicar</small></button>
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
            <label for="phone"><small><b>Buscar cliente (teléfono)</b></small></label>
            <input wire:model="phone" type="number" class="form-control mini-font-size" placeholder="Buscar cliente por telefono">
        </div>
        <div class="col-12 col-lg-3" style="display: flex!important; align-items: end!important;">
            <button class="btn btn-primary btn-block" wire:click="getClient" @if($phone == null) disabled @endif ><small>Buscar</small></button>
        </div>

        <div class="col-12 mt-2">
            <div class="col-12 col-lg-9">
                <label for="name"><small><b>Cliente @if ($client == null && $phone == null) Anonimo @endif</b></small></label>
                <input wire:model="name" type="text" class="form-control mini-font-size" placeholder="Nombre">
            </div>
            @if ($client != null && $phone != null)
                <div class="col-12 col-lg-9">
                    <label for="phone"><small><b>Telefono</b></small></label>
                    <input wire:model="phone" type="text" class="form-control mini-font-size" disabled>
                </div>
            @endif
        </div>
    </div>
</div>
