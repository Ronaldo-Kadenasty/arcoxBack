<?php

namespace App\Http\Livewire\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Illuminate\Support\Str;
use Throwable;

class AddUser extends Component
{
    public $role, $name, $address, $phone, $business, $email, $password;

    protected $messages = [
        'name.required' => 'El nombre es requerido.',
        'address.required' => 'La dirección es requerida.',
        'phone.required' => 'El telefono es requerido.',
        'phone.unique' => 'El telefono ya existe.',
        'business.required' => 'El nombre de la tienda es requerido.',
        'email.required' => 'El correo electronico es requerido.',
        'email.unique' => 'El correo electronico ya existe.',
        'password.regex' => 'Contraseña: mín. 8 caracteres, al menos 1 minúscula, 1 mayúscula, 1 número y 1 carácter especial.',
    ];

    protected function authorizeRoleCreation(string $role): void
    {
        $map = [
            'Client' => 'Crear clientes',
            'Seller' => 'Crear vendedores',
            'General Manager' => 'Crear gerentes',
        ];
        if (!isset($map[$role]) || !auth()->user()->can($map[$role])) {
            abort(403, 'No tienes permiso para crear este tipo de usuario.');
        }
    }

    public function mount($role) {
        $this->authorizeRoleCreation($role);
        $this->role = $role;
    }

    public function render()
    {
        return view('livewire.users.add-user');
    }

    public function save() {
        $this->authorizeRoleCreation($this->role);

        $this->validate([
            'name' => 'required',
            'address' => 'required',
            'phone' => 'required|unique:users',
            'business' => '',
            'email' => 'required|email|unique:users',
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

        DB::beginTransaction();
        try {
            $user = new User;
            $user->slug = Str::slug($this->name);
            $user->name = $this->name;
            $user->address = $this->address;
            $user->phone = $this->phone;
            $user->business = $this->business;
            $user->email = $this->email;
            $user->password = $this->role == 'Client' ? null : bcrypt($this->password);
            $user->save();

            $user->assignRole($this->role);
            DB::commit();
            
            return redirect('users/'.$this->role);

        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', 'Error al crear el usuario: ' . $th->getMessage());
            activity()->withProperties([
                'key' => "Error al crear un usuario",
                'component' => 'app\Http\Livewire\Users\AddUser.php',
                'function' => "save",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al crear un usuario");
        }
        
    }
}
