<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12 mb-5">
        <img class="col-12 col-md-8 col-lg-6" style="position: absolute; left: 0;" src="{{ asset('images/BARRAUNIDADESDEVENTA.svg') }}" alt="">
    </div>
    <div class="mb-3"></div>
    <form class="row g-3">
        <div class="col-auto">
            <label for="car_registration_number">Buscar por placas</label>
            <input wire:model="car_registration_number" type="text" class="form-control" placeholder="Buscar por placas">
        </div>
        <div class="col-auto">
            <label for="user">Buscar por vendedor</label>
            <select wire:model="seller_id" class="form-control">
                <option value="" selected>Seleccione una opcion</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-auto d-flex align-items-end">
            <button type="button" wire:click="resetFilters" class="btn btn-dark">Resetear filtros</button>
        </div>
        @can('Crear udvs')
            <div class="col-auto d-flex align-items-end">
                <a href="{{ route('add-udv') }}" class="btn btn-primary">Crear <i class="fas fa-plus"></i></a>
            </div>
        @endcan
    </form>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Vendedor</th>
                <th>Nombre UDV</th>
                <th>Ruta</th>
                <th>Numero de placas</th>
                <th>Editar</th>
                <th>Inventario</th>
                <th>Historial de Carga</th>
                <th>Gastos</th>
            </thead>
            <tbody>
                @foreach ($udvs as $udv)
                    <tr>
                        <td>{{ $udv->seller->name }}</td>
                        <td>{{ $udv->name }}</td>
                        <td>{{ $udv->travel_route }}</td>
                        <td>{{ $udv->car_registration_number }}</td>
                        <td> 
                            @can('Editar udvs')
                            <a href="{{ route('edit-udv', $udv->id) }}" class="btn btn-primary"><i class="fas fa-edit"></i></a>
                            @endcan
                        </td>
                        <td> 
                            @can('Ver productos')
                            <a href="{{ route('udv-products', $udv->id) }}" class="btn btn-primary">Cargar</a>
                            @endcan
                        </td>
                        <td> 
                            @can('Historial de carga')
                            <a href="{{ route('cargo-details', $udv->id) }}" class="btn btn-primary">Ver</a>
                            @endcan
                        </td>
                        <td>
                            @can('Crear gastos')
                                <div class="col-auto d-flex align-items-end">
                                    <a href="{{ route('add-bill', $udv->id) }}" class="btn btn-primary"><i class="fas fa-plus"></i></a>
                                </div>
                            @endcan
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $udvs->links() }}
    </div>

</div>
