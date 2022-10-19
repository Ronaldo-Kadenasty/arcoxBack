<div class="row d-flex justify-content-center align-items-top mt-4">
    <div class="col-12 mb-5">
        <img class="col-12 col-md-8 col-lg-6" style="position: absolute; left: 0;" src="{{ asset('images/BARRAGENERARVENTA.svg') }}" alt="">
    </div>
    <div class="mb-4"></div>
    <div class="row col-12 d-flex justify-content-center mb-4 mt-2">
        <div class="col-12 col-md-4">
            <input id="barcode" wire:keydown.enter.prevent="ScanCode(document.getElementById('barcode').value)" type="text" class="form-control text-center" placeholder="Buscar producto">
        </div>
    </div>
    <div class="col-12 col-md-12 mb-1">
        @include('livewire.sales.partials.client')
    </div>
    <div class="col-12 col-md-8">
        @include('livewire.sales.partials.detail')
    </div>
   
    <div class="col-12 col-md-4">
        @include('livewire.sales.partials.total')
        @include('livewire.sales.partials.denominations')
    </div>

    <script>
        function foco(){
            document.getElementById("barcode").focus();
        }

        document.addEventListener('livewire:load', function () {
            foco();
        })

        window.addEventListener('resetBarcodeInput', () => {
            console.log('reset Input barcode');
            document.querySelector('#barcode').value = '';
        });
    </script>

</div>
