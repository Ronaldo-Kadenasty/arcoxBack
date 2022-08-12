<?php

namespace App\Http\Livewire\Users;

use App\Models\User;
use Livewire\Component;
use Illuminate\Support\Str;
use Throwable;

class EditUser extends Component
{
    public $role, $user, $name, $address, $phone, $business, $email;

    public function mount($role, $user_id) { 
        $this->role = $role;
        $this->user = User::where('id', $user_id)->first();
        $this->name = $this->user->name;
        $this->address = $this->user->address;
        $this->phone = $this->user->phone;
        $this->business = $this->user->business;
        $this->email = $this->user->email;
    }

    public function render()
    {
        return view('livewire.users.edit-user');
    }

    public function update() {
        try {

            $this->user->slug = Str::slug($this->name);
            $this->user->name = $this->name;
            $this->user->address = $this->address;
            $this->user->phone = $this->phone;
            $this->user->business = $this->business;
            $this->user->email = $this->email;
            $this->user->update();
            
            return redirect('users/'.$this->role);

        } catch (Throwable $th) {
            dd($th);
        }
        
    }
}
