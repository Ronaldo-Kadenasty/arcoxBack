<?php

namespace App\Http\Livewire\Users;

use App\Models\User;
use Livewire\Component;
use Illuminate\Support\Str;
use Throwable;

class AddUser extends Component
{
    public $role, $name, $address, $phone, $business, $email;

    protected $messages = [
        'name.required' => 'El nombre es requerido.',
        'address.required' => 'La dirección es requerida.',
        'phone.required' => 'El telefono es requerido.',
        'phone.unique' => 'El telefono ya existe.',
        'business.required' => 'El nombre de la tienda es requerido.',
        'email.required' => 'El correo electronico es requerido.',
        'email.unique' => 'El correo electronico ya existe.',
    ];

    public function mount($role) {
        $this->role = $role;
    }

    public function render()
    {
        return view('livewire.users.add-user');
    }

    public function save() {
        $this->validate([
            'name' => 'required',
            'address' => 'required',
            'phone' => 'required|unique:users',
            'business' => '',
            'email' => 'required|email|unique:users',
        ]);

        try {
            $user = new User;
            $user->slug = Str::slug($this->name);
            $user->name = $this->name;
            $user->address = $this->address;
            $user->phone = $this->phone;
            $user->business = $this->business;
            $user->email = $this->email;
            $user->save();

            $user->assignRole($this->role);
            
            return redirect('users/'.$this->role);

        } catch (Throwable $th) {
            dd($th);
        }
        
    }
}
