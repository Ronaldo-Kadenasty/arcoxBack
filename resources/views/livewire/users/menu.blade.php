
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
            <a href="{{ route('users', 'Client') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">CLIENTES</h6>
            </a>
        </div>
    @endcan

    @can('Ver vendedores')
        <div class="col p-4">
            <a href="{{ route('users', 'Seller') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">VENDEDORES</h6>
            </a>
        </div>
    @endcan

    @can('Ver gerentes')
        <div class="col p-4">
            <a href="{{ route('users', 'General Manager') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">GERENTES</h6>
            </a>
        </div>
    @endcan
   
</div>
