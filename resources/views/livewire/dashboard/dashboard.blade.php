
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
    </style>
@endsection

<div class="row d-flex justify-content-center align-items-center mt-4">
    {{-- <div class="col p-4">
        <a href="{{ route('generateQr') }}" target="_blank" class="btn btn-primary">saveqr</a>
        {!! SimpleSoftwareIO\QrCode\Facades\QrCode::size(180)->generate('MECARD:ARCOX;NAME: '.Auth::user()->name.';ADDRESS:Xalapa Ver;TEL: 555-555-5555;EMAIL: '.Auth::user()->email.';') !!}
    </div> --}}
    <div class="col p-4">
        <a href="{{ route('products') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">ALMACEN</h6>
        </a>
    </div>
    <div class="col p-4">
        <a href="{{ route('sales') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">GENERAR VENTA</h6>
        </a>
    </div>
    <div class="col p-4">
        <a href="{{ route('sales-reports') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">CORTE DE CAJA</h6>
        </a>
    </div>
    {{-- <div class="col p-4">
        <a href="{{ route('add-product') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">AGREGAR PRODUCTO</h6>
        </a>
    </div> --}}
    <div class="col p-4">
        <a href="#" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">ESTADISTICAS</h6>
        </a>
    </div>
    {{-- <div class="col p-4">
        <a href="#" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">PREMIOS Y METAS</h6>
        </a>
    </div> --}}
    <div class="col p-4">
        <a href="{{ route('categories') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">CATEGORIAS</h6>
        </a>
    </div>
    <div class="col p-4">
        <a href="{{ route('denominations') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">DENOMINACIONES</h6>
        </a>
    </div>
    <div class="col p-4">
        <a href="#" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">USUARIOS</h6>
        </a>
    </div>
    <div class="col p-4">
        <a href="{{ route('users', 'Client') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">CLIENTES</h6>
        </a>
    </div>
    <div class="col p-4">
        <a href="{{ route('users', 'Seller') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">VENDEDORES</h6>
        </a>
    </div>
    <div class="col p-4">
        <a href="{{ route('users', 'General Manager') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">GERENTES</h6>
        </a>
    </div>

</div>
