
<div class="card col-12">
    <div class="card-body col-12">
        <h5 class="text-center mb-4">RESUMEN VENTA</h5>
        <div class="col-12">
            <h2>TOTAL: ${{ number_format($total,2) }}</h2>
            <input type="hidden" id="hiddenTotal" value="{{ $total }}">
        </div>
        <div class="col-12">
            <h4>Articulos: 
                {{ Cart::getTotalQuantity() }}
            </h4>
        </div>
    </div>
</div>
