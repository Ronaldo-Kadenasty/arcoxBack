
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
            <a href="{{ route('products') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">ALMACEN</h6>
            </a>
        </div>
    @endcan

    @can('Venta de productos')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('sales') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">GENERAR VENTA</h6>
            </a>
        </div>
    @endcan
    
    @can('Historial de ventas')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('sales-reports') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">HISTORIAL DE VENTAS</h6>
            </a>
        </div>
    @endcan

    @can('Ver proveedores')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('providers') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">PROVEEDORES</h6>
            </a>
        </div>
    @endcan

    @can('Ver categorias')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('categories') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">CATEGORIAS</h6>
            </a>
        </div>
    @endcan
   
    @can('Ver udvs')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('udvs') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">UNIDADES DE VENTA</h6>
            </a>
        </div>
    @endcan
 
    @can('Menu usuarios')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('menu-users') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">USUARIOS</h6>
            </a>
        </div>
    @endcan 
    
    @can('Ver gastos')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('bills') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">GASTOS</h6>
            </a>
        </div>
    @endcan 

    @can('Ver promociones')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('promotions') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">PROMOCIONES</h6>
            </a>
        </div>
    @endcan 

    @can('Editar configuracion')
        <div class="col-12 col-md-4 col-lg-3 p-4">
            <a href="{{ route('settings') }}" class="text-decoration-none circle d-flex justify-content-center align-items-center mx-auto p-4">
                <h6 class="text-center">CONFIGURACIÓN</h6>
            </a>
        </div>
    @endcan

</div>
