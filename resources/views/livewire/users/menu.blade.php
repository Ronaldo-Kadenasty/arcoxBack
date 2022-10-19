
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
    <div class="col-12 mb-5">
        <img class="col-12 col-md-8 col-lg-6" style="position: absolute; left: 0;" src="{{ asset('images/BARRAUSUARIOS.svg') }}" alt="">
    </div>
    <div class="mb-3"></div>
    @can('Ver clientes')
        <div class="col p-4">
            <a href="{{ route('users', 'Client') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/CLIENTES.svg') }}" alt="">
            </a>
        </div>
    @endcan

    @can('Ver vendedores')
        <div class="col p-4">
            <a href="{{ route('users', 'Seller') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/VENDEDORES.svg') }}" alt="">
            </a>
        </div>
    @endcan

    @can('Ver gerentes')
        <div class="col p-4">
            <a href="{{ route('users', 'General Manager') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/GERENTES.svg') }}" alt="">
            </a>
        </div>
    @endcan
   
</div>
