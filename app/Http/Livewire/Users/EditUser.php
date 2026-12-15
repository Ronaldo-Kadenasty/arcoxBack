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
        'password.regex' => 'Contraseña: mín. 8 caracteres, al menos 1 minúscula, 1 mayúscula, 1 número y 1 carácter especial.',
    ];

    protected function authorizeRoleEdit(string $role): void
    {
        $map = [
            'Client' => 'Editar clientes',
            'Seller' => 'Editar vendedores',
            'General Manager' => 'Editar gerentes',
        ];
        if (!isset($map[$role]) || !auth()->user()->can($map[$role])) {
            abort(403, 'No tienes permiso para editar este tipo de usuario.');
        }
    }
    
    public function mount($role, $user_id) { 
        $this->authorizeRoleEdit($role);
        $this->user = User::where('id', $user_id)->first();
        if (!$this->user || !$this->user->hasRole($role)) {
            abort(404);
        }
        $this->role = $role;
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
        $this->authorizeRoleEdit($this->role);
        if (!$this->user || !$this->user->hasRole($this->role)) {
            abort(403);
        }

        $this->validate([
            'name' => 'required',
            'address' => 'required',
            'phone' => 'required|unique:users,phone,'.$this->user->id,
            'business' => '',
            'email' => 'required|email|unique:users,email,'.$this->user->id,
        ]);

        // Contraseña opcional al editar: solo se valida y actualiza si el usuario ingresó una nueva
        if (!$this->user->hasRole('Client') && !empty($this->password)) {
            $this->validate([
                'password' => [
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
            if (!$this->user->hasRole('Client') && !empty($this->password)) {
                $this->user->password = bcrypt($this->password);
            }
            $this->user->update();
            
            return redirect('users/'.$this->role);

        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al actualizar el usuario: ' . $th->getMessage());
            activity()->withProperties([
                'key' => "Error al editar un usuario",
                'component' => 'app\Http\Livewire\Users\EditUser.php',
                'function' => "update",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al editar un usuario");
        }
        
    }
}
