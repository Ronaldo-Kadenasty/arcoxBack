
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
