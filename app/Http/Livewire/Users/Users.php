<?php

namespace App\Http\Livewire\Users;

use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class Users extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $name, $role;

    protected function authorizeRoleView(string $role): void
    {
        $map = [
            'Client' => 'Ver clientes',
            'Seller' => 'Ver vendedores',
            'General Manager' => 'Ver gerentes',
        ];
        if (!isset($map[$role]) || !auth()->user()->can($map[$role])) {
            abort(403, 'No tienes permiso para ver este listado.');
        }
    }

    public function mount($role) {
        $this->authorizeRoleView($role);
        $this->role = $role;
    }

    public function updatingName() {
        $this->resetPage();
    }

    public function render()
    {
        $users = User::with(['roles'])->whereHas('roles',function($query) {
            $query->where('name',$this->role);
        })->where( function($query) {
            if($this->name) {
                $query->where('name', 'LIKE', '%' . $this->name . '%');
            }
        })->latest('id')->paginate(15);

        return view('livewire.users.users', compact('users'));
    }

    public function changeStatus($user_id) {
        $map = [
            'Client' => 'Editar clientes',
            'Seller' => 'Editar vendedores',
            'General Manager' => 'Editar gerentes',
        ];
        if (!isset($map[$this->role]) || !auth()->user()->can($map[$this->role])) {
            $this->dispatchBrowserEvent('error', 'No tienes permiso para modificar el estado de este usuario');
            return;
        }

        $user = User::find($user_id);
        if (!$user || !$user->hasRole($this->role)) {
            $this->dispatchBrowserEvent('warning', 'Usuario no encontrado');
            return;
        }

        if ($user->id === auth()->id()) {
            $this->dispatchBrowserEvent('warning', 'No puedes bloquear tu propia cuenta');
            return;
        }

        $user->is_active = !$user->is_active;
        $user->update();

        if($user->is_active) {
            $this->dispatchBrowserEvent('success', 'Usuario desbloqueado');
        } else {
            $this->dispatchBrowserEvent('success', 'Usuario bloqueado');
        }
    }

    public function resetFilters() {
        $this->reset('name');
        $this->resetPage();
    }
}
