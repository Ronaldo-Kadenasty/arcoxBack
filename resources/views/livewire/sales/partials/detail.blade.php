<div class="card col-12">
    <div class="card-body col-12">
        @if ($itemsQuantity > 0)
            <div class="table-responsive mt-0 mb-0">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 56px;"></th>
                            <th>Descripción</th>
                            <th class="text-nowrap">Precio</th>
                            <th style="width: 96px;">Cant.</th>
                            <th class="text-nowrap">Importe</th>
                            <th class="text-end text-nowrap">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($cart as $item)
                            <tr wire:key="pos-row-{{ $item->id }}">
                                <td>
                                    @if (!empty($item->attributes->image))
                                        <img src="{{ asset($item->attributes->image) }}" alt="{{ $item->name }}" height="44" width="44" class="rounded" loading="lazy" style="object-fit: cover;" />
                                    @else
                                        <div class="rounded bg-light d-flex align-items-center justify-content-center text-muted" style="width: 44px; height: 44px;">
                                            <i class="fas fa-box"></i>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="pos-fw-semibold text-dark" style="font-size: 0.88rem;">{{ $item->name }}</div>
                                    <div class="pos-meta-line">
                                        @if (!empty($item->attributes->type))
                                            <span>
                                                {{ $item->attributes->type }}@if ($item->attributes->type == 'Paquete' && !empty($item->attributes->pieces_per_package)) c/{{ $item->attributes->pieces_per_package }}@endif
                                            </span>
                                        @endif
                                        @if (!empty($item->attributes->barcode))
                                            <span class="mx-1">&middot;</span><span>{{ $item->attributes->barcode }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-nowrap"><small class="pos-fw-semibold">${{ number_format($item->price, 2) }}</small></td>
                                <td>
                                    <input type="number"
                                        id="r{{ $item->id }}"
                                        wire:key="pos-qty-{{ $item->id }}-{{ $item->quantity }}"
                                        wire:change="updateQuantity({{ $item->id }}, $event.target.value)"
                                        min="0"
                                        class="form-control mini-font-size text-center"
                                        value="{{ $item->quantity }}">
                                </td>
                                <td class="text-nowrap">
                                    <small class="pos-fw-semibold">${{ number_format(($item->price * $item->quantity), 2) }}</small>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-primary pos-compact-btn" wire:click="decreaseQuantity({{ $item->id }})" title="Restar 1"><i class="fas fa-minus"></i></button>
                                    <button type="button" class="btn btn-primary pos-compact-btn" wire:click="increaseQuantity({{ $item->id }})" title="Sumar 1"><i class="fas fa-plus"></i></button>
                                    <button type="button" class="btn btn-danger pos-compact-btn" wire:click="removeItem({{ $item->id }})" title="Eliminar"><i class="fas fa-trash"></i></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <h5 class="text-center text-muted py-4">Agregar productos a la venta</h5>
        @endif

        <div wire:loading.inline wire:target="saveSale">
            <h5 class="text-danger text-center mt-3">Guardando venta...</h5>
        </div>
    </div>
</div>
