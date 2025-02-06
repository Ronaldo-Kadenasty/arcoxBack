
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
    @can('Ver productos')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('products') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/ALMACEN.svg') }}" alt="almacen" loading="lazy">
            </a>

        </div>
    @endcan

    @can('Venta de productos')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('sales') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/GENERARVENTA.svg') }}" alt="venta" loading="lazy">
            </a>
        </div>
    @endcan

    @can('Historial de ventas')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('sales-reports') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/HISTORIALDEVENTAS.svg') }}" alt="historial" loading="lazy">
            </a>
        </div>
    @endcan

    @can('Ver proveedores')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('providers') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/PROVEEDORES.svg') }}" alt="provedores" loading="lazy">
            </a>
        </div>
    @endcan

    @can('Ver categorias')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('categories') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/CATEGORIAS.svg') }}" alt="categoria" loading="lazy">
            </a>
        </div>
    @endcan

    @can('Ver udvs')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('udvs') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/UNIDADESDEVENTA.svg') }}" alt="udvs" loading="lazy">
            </a>
        </div>
    @endcan

    @can('Menu usuarios')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('menu-users') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/USUARIOS.svg') }}" alt="usuarios" loading="lazy">
            </a>
        </div>
    @endcan

    @can('Ver gastos')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('bills') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/GASTOS.svg') }}" alt="gastos" loading="lazy">
            </a>
        </div>
    @endcan

    @can('Ver promociones')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('promotions') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/PROMOCIONES.svg') }}" alt="promociones" loading="lazy">
            </a>
        </div>
    @endcan

    @can('Editar configuracion')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('settings') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto">
                <img src="{{ asset('images/CONFIGURACION.svg') }}" alt="configuracion" loading="lazy">
            </a>
        </div>
    @endcan

</div>
