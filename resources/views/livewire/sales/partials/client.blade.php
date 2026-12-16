@if ($promotions->count() > 0)
<div class="card col-12 mb-3">
    <div class="card-body col-12">
        <div class="table-responsive mt-0 mb-0">
            <table class="table table-sm mini-font-size align-middle mb-0">
                <thead>
                    <tr>
                        <th>Promoción</th>
                        <th>Regalo</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($promotions as $detail)
                        @php
                            $isApplied = in_array((int) $detail->id, $appliedPromotionIds, true);
                        @endphp
                        <tr>
                            <td>
                                <b>
                                    @if ($detail->promotion->code == 'CxP')
                                        Compra ${{ number_format($detail->amount, 2) }}
                                    @elseif ($detail->promotion->code == 'CPxP')
                                        Compra {{ $detail->total_items }} {{ $detail->product ? $detail->product->name : '' }}
                                    @endif
                                </b>
                            </td>
                            <td>
                                @foreach ($detail->promotionProducts as $item)
                                    @if ($item->product)
                                        <b>1x {{ $item->product->name }}</b><br>
                                    @endif
                                @endforeach
                            </td>
                            <td class="text-end">
                                @if ($isApplied)
                                    <span class="badge bg-success">Aplicada</span>
                                @else
                                    <button type="button" onclick="applyPromotion({{ $detail->id }})" class="btn btn-primary pos-compact-btn">
                                        Aplicar
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

<div class="card col-12 mb-3">
    <div class="card-body col-12">
        <div class="row g-2 align-items-end">
            <div class="col-8 col-lg-9">
                <label for="posClientPhone"><small><b>Buscar cliente (teléfono)</b></small></label>
                <input id="posClientPhone"
                    wire:model.defer="phone"
                    wire:keydown.enter.prevent="getClient"
                    type="text"
                    inputmode="tel"
                    class="form-control mini-font-size"
                    placeholder="Teléfono del cliente"
                    autocomplete="off">
            </div>
            <div class="col-4 col-lg-3 d-grid">
                <button type="button" class="btn btn-primary pos-compact-btn" wire:click="getClient">Buscar</button>
            </div>
        </div>

        <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-center">
            @if ($client)
                <div>
                    <div class="small pos-fw-semibold text-dark">{{ $client->name }}</div>
                    <div class="pos-meta-line">Tel: {{ $client->phone }}</div>
                </div>
                <button type="button" wire:click="clearClient" class="btn btn-outline-secondary pos-compact-btn" title="Quitar cliente">
                    <i class="fas fa-times"></i>
                </button>
            @else
                <span class="pos-meta-line">Cliente: <strong>Anónimo (público general)</strong></span>
            @endif
        </div>
    </div>
</div>
