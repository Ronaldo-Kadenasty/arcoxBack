<?php

namespace App\Http\Livewire\Settings;

use App\Models\Setting;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class Settings extends Component
{
    use WithPagination;
    
    protected $paginationTheme = 'bootstrap';

    public $settings;
    // Reglas de validaciones para actualizar datos de las cuentas
    protected $rules = [
        'settings.*.column_name' => 'required',
        'settings.*.discount' => 'required',
    ];

    public function mount() {
        $this->settings = Setting::all();
    }

    public function render()
    {
        return view('livewire.settings.settings');
    }

    public function update() {
        $this->validate();
 
        try {
            foreach ($this->settings as $setting) {
                $setting->update();
            }
            $this->dispatchBrowserEvent('success', 'Información actualizada');
        }  catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al editar la configuración",
                'component' => 'app\Http\Livewire\Settings\Settings.php',
                'function' => "update",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al editar la configuración"); 
        };
    }
}
