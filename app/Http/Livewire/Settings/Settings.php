<?php

namespace App\Http\Livewire\Settings;

use App\Models\Setting;
use Illuminate\Support\Facades\DB;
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
        'settings.*.value' => 'required|numeric|min:0',
    ];

    public function mount() {
        $this->settings = Setting::all();
    }

    public function render()
    {
        return view('livewire.settings.settings');
    }

    public function update() {
        $rules = [];
        foreach ($this->settings as $index => $setting) {
            $rules["settings.{$index}.value"] = $setting->slug === 'descuento-sat'
                ? 'required|numeric|min:0|max:100'
                : 'required|numeric|min:0';
        }
        $this->validate($rules);
 
        DB::beginTransaction();
        try {
            foreach ($this->settings as $setting) {
                $setting->update();
            }
            DB::commit();
            $this->dispatchBrowserEvent('success', 'Información actualizada');
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al editar la configuración",
                'component' => 'app\Http\Livewire\Settings\Settings.php',
                'function' => "update",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al editar la configuración"); 
        }
    }
}
