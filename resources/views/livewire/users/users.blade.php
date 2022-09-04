<div class="row d-flex justify-content-center align-items-center mt-4">
    <div class="col-12">
        <h1 class="text-center">
            @if ($this->role == 'Administrator')
                ADMINISTRADORES
            @elseif($this->role == 'Client')
                CLIENTES
            @elseif($this->role == 'Seller')
                VENDEDORES
            @elseif($this->role == 'General Manager')
                GERENTES
            @endif
        </h1>
    </div>
    <form class="row g-3">
        <div class="col-auto">
            <label for="name">Buscar por nombre</label>
            <input wire:model="name" type="text" class="form-control" placeholder="Nombre">
        </div>
        <div class="col-auto d-flex align-items-end">
            <button type="button" wire:click="resetFilters" class="btn btn-dark">Resetear filtros</button>
        </div>
        @canany(['Crear clientes', 'Crear gerentes', 'Crear vendedores'])
        <div class="col-auto d-flex align-items-end">
            <a href="{{ route('add-user', $this->role) }}" class="btn btn-primary">Crear <i class="fas fa-plus"></i></a>
        </div>
        @endcanany
    </form>
    <div class="table-responsive">
        <table class="table table-striped text-nowrap">
            <thead>
                <th>Nombre</th>
                <th>Dirección</th>
                <th>Telefono</th>
                <th>Nombre de negocio</th>
                @if($this->role == 'Client')
                    <th>Qr</th>
                @endif
                <th>Editar</th>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td class="text-wrap">{{ $user->address }}</td>
                        <td>{{ $user->phone }}</td>
                        <td>{{ $user->business }}</td>
                        <td> 
                            @if($this->role == 'Client')
                            <a href="{{ route('generateQr', $user->id) }}" target="_blank" class="btn btn-primary">Ver</a>
                            @endif
                        </td>
                        <td> 
                            @canany(['Editar clientes', 'Editar gerentes', 'Editar vendedores'])
                            <a href="{{ route('edit-user', [$this->role, $user->id]) }}" class="btn btn-primary"><i class="fas fa-edit"></i></a>
                            @endcanany
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $users->links() }}
    </div>

</div>
