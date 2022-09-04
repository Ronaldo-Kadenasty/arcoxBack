<?php

namespace App\Http\Livewire\Providers;

use App\Models\Providers as Provider;
use Livewire\Component;
use Throwable;

class EditProvider extends Component
{
    public $name;

    protected $messages = [
        'name.required' => 'El nombre es requerido.',
    ];

    public function mount($provider_id) { 
        $this->provider = Provider::where('id', $provider_id)->first();
        $this->name = $this->provider->name;;
    }


    public function render()
    {
        return view('livewire.providers.edit-provider');
    }

    public function update() {
        $this->validate([
            'name' => 'required',
        ]);
        
        try {
            $this->provider->name = $this->name;
            $this->provider->update();
            
            return redirect('providers');

        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al actualizar un proveedor",
                'component' => 'app\Http\Livewire\Providers\EditProvider.php',
                'function' => "update",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al actualizar un proveedor");   
        }
        
    }
}
