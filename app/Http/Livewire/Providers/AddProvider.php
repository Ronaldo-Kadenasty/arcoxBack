<?php

namespace App\Http\Livewire\Providers;

use App\Models\Category;
use App\Models\Providers as Provider;
use Livewire\Component;
use Throwable;

class AddProvider extends Component
{
    public $name, $category_id;

    protected $messages = [
        'name.required' => 'El nombre es requerido.',
        'category_id.required' => 'La categoria es requerida.',
    ];

    public function render()
    {
        $categories = Category::get();
        return view('livewire.providers.add-provider', compact('categories'));
    }

    public function save() {
        $this->validate([
            'name' => 'required',
            'category_id' => 'required',
        ]);
        
        try {
            $provider = new Provider;
            $provider->name = $this->name;
            $provider->category_id = $this->category_id;
            $provider->save();
            
            $this->dispatchBrowserEvent('success', 'Proveedor creado correctamente');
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
