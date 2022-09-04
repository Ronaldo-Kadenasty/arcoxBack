<?php

namespace App\Http\Livewire\Providers;

use App\Models\Providers as Provider;
use Livewire\Component;
use Throwable;

class AddProvider extends Component
{
    public $name;

    protected $messages = [
        'name.required' => 'El nombre es requerido.',
    ];

    public function render()
    {
        return view('livewire.providers.add-provider');
    }

    public function save() {
        $this->validate([
            'name' => 'required',
        ]);
        
        try {
            $provider = new Provider;
            $provider->name = $this->name;
            $provider->save();
            
            return redirect('providers');

        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al crear un proveedor",
                'component' => 'app\Http\Livewire\Providers\AddProvider.php',
                'function' => "save",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al crear un proveedor");   
        }
        
    }
}
