<div class="row d-flex justify-content-center align-items-center">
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
                <th>Bloquear usuario</th>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td class="text-wrap">{{ $user->address }}</td>
                        <td>{{ $user->phone }}</td>
                        <td>{{ $user->business }}</td>
                        @if($this->role == 'Client')
                            <td>
                                <a href="{{ route('generateQr', $user->id) }}" target="_blank" class="btn btn-primary">Ver</a>
                            </td>
                        @endif
                        <td>
                            @canany(['Editar clientes', 'Editar gerentes', 'Editar vendedores'])
                            <a href="{{ route('edit-user', [$this->role, $user->id]) }}" class="btn btn-primary"><i class="fas fa-edit"></i></a>
                            @endcanany
                        </td>
                        <td>
                            <button class="btn @if($user->is_active) btn-danger @else btn-primary @endif" wire:click="changeStatus({{ $user->id }})">
                                @if($user->is_active)
                                    Bloquear
                                @else
                                    Desbloquear
                                @endif
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $users->links() }}
    </div>

    <script>
        document.addEventListener('livewire:load', function () {
            let role = @this.role;
            let img = '';
            if(role == 'Administrator') {
                img = '';
            }
            if(role == 'Client') {
                img = 'BARRACLIENTES';
            }
            if(role == 'Seller') {
                img = 'BARRAVENDEDORES';
            }
            if(role == 'General Manager') {
                img = 'BARRAGERENTES';
            }

            Livewire.emit('changeLabel', 'images/'+img+'.svg');
        });
    </script>

</div>
