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

    public function resetFilters() {
        $this->reset('name');
    }
}
