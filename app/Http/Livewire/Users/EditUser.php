<?php

namespace App\Http\Livewire\Users;

use App\Models\User;
use Livewire\Component;
use Illuminate\Support\Str;
use Throwable;

class EditUser extends Component
{
    public $role, $user, $name, $address, $phone, $business, $email, $password;

    protected $messages = [
        'name.required' => 'El nombre es requerido.',
        'address.required' => 'La dirección es requerida.',
        'phone.required' => 'El telefono es requerido.',
        'phone.unique' => 'El telefono ya existe.',
        'business.required' => 'El nombre de la tienda es requerido.',
        'email.required' => 'El correo electronico es requerido.',
        'email.unique' => 'El correo electronico ya existe.',
        'password.regex' => 'Contraseña. Mín. 8 caracteres, al menos 1 letra minúscula, al menos 1 mayúscula, al menos 1 carácter especial.',
    ];
    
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
        $this->validate([
            'name' => 'required',
            'address' => 'required',
            'phone' => 'required|unique:users,phone,'.$this->user->id,
            'business' => '',
            'email' => 'required|email|unique:users,email,'.$this->user->id,
        ]);

        if($this->role != 'Client') {
            $this->validate([
                'password' => [
                    'required',
                    'min:8',
                    'regex:/[a-z]/',
                    'regex:/[A-Z]/',
                    'regex:/[0-9]/',
                    'regex:/[$@$¡!¿?%*+-.;,_=#&|°<>()^"]/',
                ],
            ]);
        }

        try {

            $this->user->slug = Str::slug($this->name);
            $this->user->name = $this->name;
            $this->user->address = $this->address;
            $this->user->phone = $this->phone;
            $this->user->business = $this->business;
            $this->user->email = $this->email;
            $this->user->password = $this->role == 'Client' ? null : bcrypt($this->password);
            $this->user->update();
            
            return redirect('users/'.$this->role);

        } catch (Throwable $th) {
            dd($th);
        }
        
    }
}
