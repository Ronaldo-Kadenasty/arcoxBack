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

    public function mount($role) {
        $this->role = $role;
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
        $user = User::find($user_id);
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
    }
}
