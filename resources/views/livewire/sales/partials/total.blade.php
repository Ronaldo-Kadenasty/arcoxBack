
<div class="card col-12">
    <div class="card-body col-12">
        <h6 class="text-center"><small><b>RESUMEN VENTA</b></small></h6>
        <div class="col-12">
            <h6>
                <small><b>Total:</b> ${{ number_format($total,2) }}</small>
                @if ($give_away)
                    <small><b>Descuento de producto regalado:</b> ${{ number_format($discount_for_gift_products,2) }}</small>            
                @endif
            </h6>
            <input type="hidden" id="hiddenTotal" value="{{ $total }}">
        </div>
        <div class="col-12">
            <h6>
                <small><b>Articulos totales:</b> {{ Cart::getTotalQuantity() }}</small>
                @if ($give_away)
                    <small><b>Articulos regalados:</b> {{ $gift_products }}</small>               
                @endif
            </h6>
        </div>
    </div>
</div>
<div class="card col-12">
    <div class="row card-body col-12">
        <div class="col-12 col-md-12">
            <label for="discount_for_purchase_quantity"><small><b>Porcentage de descuento por compra (Max. {{ $max_discount_percent }}%)</b></small></label>
            <input id="discount" wire:model="discount_for_purchase_quantity" wire:change="disocuntForPurchaseQuantity(document.getElementById('discount').value)" value="{{ $discount_for_purchase_quantity }}" type="number" class="form-control mini-font-size" placeholder="Maximo porcentage de descuento es  {{ $max_discount_percent }}%">
        </div>
        @if ($total_discount > 0)
            <h6 class="my-2 col-12">
                <small><b>Descuento:</b> ${{ number_format($total_discount,2) }}</small> 
                <small><b>Total a pagar:</b> ${{ number_format($total - $total_discount,2) }}</small>
            </h6>
        @endif
        <div class="col-12 col-md-8">
            <label for="efectivo"><small><b>Efectivo</b></small></label>
            <input id="cash" wire:model="efectivo" wire:change="ACash(document.getElementById('cash').value)" value="{{ $efectivo }}" type="number" class="form-control mini-font-size" placeholder="Efectivo">
        </div>
        <div class="col-12 col-md-4" style="display: flex!important; align-items: end!important;">
            <button wire:click="resetAmount" class="btn btn-secondary btn-block"><small>Borrar</small></button>
        </div>
       

        <h6 class="my-2 col-12"><small><b>Cambio:</b> ${{ number_format($change,2) }}</small></h6>
        <div class="row justify-content-between col-12">
            <div class="col-12 col-lg-6">
                @if ($total > 0)
                    <button wire:click="clearCart()" class="btn btn-dark"><small>Cancelar compra</small></button>
                @endif
            </div>
            <div class="col-12 col-lg-6">
                @if ($efectivo >= ($total - $total_discount) && $total > 0)
                    <button onclick="saveSale()" class="btn btn-dark"><small>Guardar compra</small></button>
                @endif
            </div>
        </div>
    </div>
</div>
