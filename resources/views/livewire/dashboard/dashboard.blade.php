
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

<div class="row d-flex justify-content-start align-items-center mt-4">
    <div class="col-12 col-md-4 col-lg-3 p-4">
        <a href="{{ route('products') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">ALMACEN</h6>
        </a>
    </div>
    <div class="col-12 col-md-4 col-lg-3 p-4">
        <a href="{{ route('sales') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">GENERAR VENTA</h6>
        </a>
    </div>
    <div class="col-12 col-md-4 col-lg-3 p-4">
        <a href="{{ route('sales-reports') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">HISTORIAL DE VENTAS</h6>
        </a>
    </div>
    <div class="col-12 col-md-4 col-lg-3 p-4">
        <a href="{{ route('sales-reports') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">CORTE DE CAJA</h6>
        </a>
    </div>
    <div class="col-12 col-md-4 col-lg-3 p-4">
        <a href="{{ route('providers') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">PROVEEDORES</h6>
        </a>
    </div>
    {{-- <div class="col p-4">
        <a href="#" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">PREMIOS Y METAS</h6>
        </a>
    </div> --}}
    <div class="col-12 col-md-4 col-lg-3 p-4">
        <a href="{{ route('categories') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">CATEGORIAS</h6>
        </a>
    </div>
    {{-- <div class="col p-4">
        <a href="{{ route('denominations') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">DENOMINACIONES</h6>
        </a>
    </div> --}}
    <div class="col-12 col-md-4 col-lg-3 p-4">
        <a href="{{ route('udvs') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">UNIDADES DE VENTA</h6>
        </a>
    </div>
    <div class="col-12 col-md-4 col-lg-3 p-4">
        <a href="{{ route('menu-users') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">USUARIOS</h6>
        </a>
    </div>
    <div class="col-12 col-md-4 col-lg-3 p-4">
        <a href="{{ route('settings') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
            <h6 class="text-center">CONFIGURACIÓN</h6>
        </a>
    </div>

</div>
