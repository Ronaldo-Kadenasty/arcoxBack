
@section('css')
<style>
    .circle {
        width: 150px;
        height: 150px;
        background-color: #ffffff;
        color: #000;
        border-radius: 50%;
        margin: 5px;
        border: solid 1px #FFFCF9;
    }

    .h6, h6 {
        font-size: 0.9rem;
    }
</style>
@endsection

<div class="row d-flex justify-content-center align-items-center mt-4">
    @can('Ver clientes')
        <div class="col p-4">
            <a href="{{ route('users', 'Client') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/CLIENTES.svg') }}" alt="clientes" loading="lazy">
            </a>
        </div>
    @endcan

    @can('Ver vendedores')
        <div class="col p-4">
            <a href="{{ route('users', 'Seller') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/VENDEDORES.svg') }}" alt="vendedores" loading="lazy">
            </a>
        </div>
    @endcan

    @can('Ver gerentes')
        <div class="col p-4">
            <a href="{{ route('users', 'General Manager') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/GERENTES.svg') }}" alt="gerentes" loading="lazy">
            </a>
        </div>
    @endcan

    <script>
        document.addEventListener('livewire:load', function () {
            Livewire.emit('changeLabel', 'images/BARRAUSUARIOS.svg');
        });
    </script>

</div>
