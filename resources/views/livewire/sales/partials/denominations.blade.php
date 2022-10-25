
<div class="card col-12">
    <div class="card-body col-12">
        <div class="container mt-4 px-0">
            <div class="col-auto d-flex">
                <input id="cash" wire:model="efectivo" wire:keydown.enter="ACash(document.getElementById('cash').value)" value="{{ $efectivo }}" type="number" class="form-control" placeholder="Efectivo">
                <button wire:click="resetAmount" class="btn btn-secondary">Borrar</button>
            </div>
        </div>
        <h4 class="text-center my-2">Cambio: ${{ number_format($change,2) }}</h4>
        <div class="row justify-content-between mt-4">
            <div class="col-12 col-lg-6">
                @if ($total > 0)
                    <button wire:click="clearCart()" class="btn btn-dark">Cancelar compra</button>
                @endif
            </div>
            <div class="col-12 col-lg-6">
                @if ($efectivo >= $total && $total > 0)
                    <button wire:click="saveSale" class="btn btn-dark">Guardar compra</button>
                @endif
            </div>
        </div>
    </div>
</div>