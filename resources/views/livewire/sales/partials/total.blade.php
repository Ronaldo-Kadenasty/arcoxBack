@php
    $payable = max(0, round($total - $total_discount, 2));
    $canSave = $itemsQuantity > 0 && $total > 0 && ((float) $efectivo >= $payable) && ($payable == 0 || (float) $efectivo > 0);
@endphp

<div class="card col-12 mb-3">
    <div class="card-body col-12">
        <h6 class="text-center mb-3"><small><b>RESUMEN VENTA</b></small></h6>

        <div class="d-flex justify-content-between mb-1 small">
            <span class="text-muted">Subtotal:</span>
            <strong>${{ number_format($total, 2) }}</strong>
        </div>

        @if ($give_away)
        <div class="d-flex justify-content-between mb-1 small text-success">
            <span>Descuento por regalos ({{ $gift_products }} art.):</span>
            <strong>-${{ number_format($discount_for_gift_products, 2) }}</strong>
        </div>
        @endif

        <div class="d-flex justify-content-between small">
            <span class="text-muted">Artículos totales:</span>
            <strong>{{ $itemsQuantity }}</strong>
        </div>
        <input type="hidden" id="hiddenTotal" value="{{ $total }}">
    </div>
</div>

<div class="card col-12">
    <div class="card-body col-12">
        <div class="mb-2">
            <label for="discount"><small><b>Porcentaje de descuento por compra (Max. {{ $max_discount_percent }}%)</b></small></label>
            <input id="discount"
                wire:model.debounce.250ms="discount_for_purchase_quantity"
                type="number"
                min="0"
                max="{{ $max_discount_percent }}"
                step="0.5"
                class="form-control mini-font-size"
                placeholder="Máximo {{ $max_discount_percent }}%">
        </div>

        @if ($total_discount > 0)
        <div class="d-flex justify-content-between small text-success mb-1">
            <span>Descuento ({{ $discount_for_purchase_quantity }}%):</span>
            <strong>-${{ number_format($total_discount, 2) }}</strong>
        </div>
        @endif

        <div class="d-flex justify-content-between align-items-center py-2 px-2 mb-2 bg-light rounded">
            <span class="small fw-bold">TOTAL A PAGAR:</span>
            <span class="fw-bold">${{ number_format($payable, 2) }}</span>
        </div>

        <div class="row g-2 align-items-end mb-2">
            <div class="col-8">
                <label for="cash"><small><b>Efectivo</b></small></label>
                <input id="cash"
                    wire:model.debounce.250ms="efectivo"
                    type="number"
                    min="0"
                    step="0.01"
                    class="form-control mini-font-size"
                    placeholder="Efectivo recibido">
            </div>
            <div class="col-4 d-grid">
                <button type="button" wire:click="resetAmount" class="btn btn-secondary pos-compact-btn">Borrar</button>
            </div>
        </div>

        <div class="d-flex justify-content-between mb-3 small">
            <span class="text-muted">Cambio:</span>
            <strong class="{{ $change < 0 ? 'text-danger' : 'text-dark' }}">${{ number_format(max(0, $change), 2) }}</strong>
        </div>

        <div class="d-grid gap-2">
            @if ($canSave)
                <button type="button" onclick="saveSale()" wire:loading.attr="disabled" class="btn btn-dark">
                    <i class="fas fa-check me-1"></i> Guardar compra
                </button>
            @endif
            @if ($itemsQuantity > 0)
                <button type="button" wire:click="clearCart()" wire:loading.attr="disabled" class="btn btn-outline-secondary">
                    Cancelar compra
                </button>
            @endif
        </div>
    </div>
</div>
