<?php

namespace App\Http\Livewire\Providers;

use App\Models\Category;
use App\Models\Providers as Provider;
use Livewire\Component;
use Throwable;

class EditProvider extends Component
{
    public $provider, $name, $category_id;

    protected $messages = [
        'name.required' => 'El nombre es requerido.',
        'category_id.required' => 'La categoria es requerida.',
        'category_id.exists' => 'La categoría seleccionada no existe.',
    ];

    public function mount($provider_id) { 
        $this->provider = Provider::where('id', $provider_id)->first();
        if (!$this->provider) {
            abort(404);
        }
        $this->name = $this->provider->name;
        $this->category_id = $this->provider->category_id;
    }


    public function render()
    {
        $categories = Category::get();
        return view('livewire.providers.edit-provider', compact('categories'));
    }

    public function update() {
        $this->validate([
            'name' => 'required',
            'category_id' => 'required|exists:categories,id',
        ]);
        
        try {
            $this->provider->name = $this->name;
            $this->provider->category_id = $this->category_id;
            $this->provider->update();

            $this->dispatchBrowserEvent('success', 'Proveedor actualizado correctamente');
            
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
