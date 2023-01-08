<div class="row d-flex justify-content-center align-items-top">

    <div class="row col-12 d-flex justify-content-center mb-1 ">
        <div class="col-12 col-md-4">
            <input id="barcode" wire:keydown.enter.prevent="ScanCode(document.getElementById('barcode').value, 'code')" type="text" class="form-control text-center" placeholder="Buscar producto">
        </div>
        <div class="col-12 col-md-4">
            <input id="nameSaleProducts" wire:keydown.enter.prevent="ScanCode(document.getElementById('nameSaleProducts').value, 'name')" class="form-control text-center" list="datalistSaleProducts" placeholder="Busca el nombre de un producto..." autocomplete="off">
            <datalist id="datalistSaleProducts">
                @foreach ($products as $product)
                    <option value="{{ $product->name }}">
                @endforeach
            </datalist>
        </div>
    </div>
    <div class="col-12 col-md-7">
        @include('livewire.sales.partials.detail')
    </div>
   
    <div class="col-12 col-md-5">
        @include('livewire.sales.partials.client')
        @include('livewire.sales.partials.total')
        @include('livewire.sales.partials.denominations')
    </div>

    <script>
        function foco(){
            document.getElementById("barcode").focus();
        }

        document.addEventListener('livewire:load', function () {
            Livewire.emit('changeLabel', 'images/BARRAGENERARVENTA.svg');
            foco();
        })

        window.addEventListener('resetBarcodeInput', () => {
            document.querySelector('#barcode').value = '';
            document.querySelector('#nameSaleProducts').value = '';
        });

        function applyPromotion(detailId) {
            Swal.fire({
                    title: '¿Seguro que desea aplicar esta promoción?',
                    showCancelButton: true,
                    confirmButtonText: 'Confirmar',
                }).then((result) => {
                if (result.isConfirmed) {
                   @this.addPromotion(detailId);
                }
            })
        }
    </script>

</div>
