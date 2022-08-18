<div class="row d-flex justify-content-center align-items-top mt-4">
    <div class="row col-12 d-flex justify-content-center mb-4">
        <div class="col-12 col-md-4">
            <input id="code" wire:keydown.enter.prevent="ScanCode(document.getElementById('code').value)" type="text" class="form-control text-center" placeholder="Buscar producto">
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

</div>
