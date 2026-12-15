<?php

namespace App\Http\Livewire\Providers;

use App\Models\Product;
use App\Models\Providers as Provider;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class Providers extends Component
{
    use WithPagination;
     
    protected $paginationTheme = 'bootstrap';

    public $category_id, $name, $product_name, $provi = [], $last_cost, $option, $type = 'automatic';

    public function mount() {
        $this->product_name = null;
        $this->provi = [];
    }

    public function render()
    {
        $products = Product::with('provider')->where( function($query) {
            if($this->name) {
                $query->where('name', 'LIKE', '%' . $this->name . '%');
            }
        })->latest('id')->paginate(15);
        $providers = Provider::with('category')->get();

        return view('livewire.providers.providers', compact('products', 'providers'));
    }

    public function updatingName() {
        $this->resetPage();
    }

    public function resetFilters() {
        $this->reset('name');
        $this->resetPage();
    }

    public function updatingType($value) {
        $this->reset('provi', 'option', 'last_cost');
    }

    public function getProduct($product_id) {
        $this->reset('provi', 'option', 'last_cost');
        $this->product_name = Product::where('id',$product_id)->first();
    }

    public function changeColor() {
        if (!is_array($this->provi)) {
            $this->option = null;
            return;
        }
        $valid = array_filter($this->provi, fn ($v) => $v !== '' && $v !== null && is_numeric($v));
        if (empty($valid)) {
            $this->option = null;
            return;
        }
        $bestOption = min($valid);
        $this->option = array_search($bestOption, $valid);
    }

    public function buyAutomatic() {
        try {
            // $bestOption = min($this->provi);
            // $bestProvider = array_search($bestOption, $this->provi);
            // $this->product_name->provider_id = intval($bestProvider);
            // $this->product_name->last_price = floatval($bestOption);
            // $this->product_name->save();
            $this->dispatchBrowserEvent('success', 'Datos de compra guardados correctamente');
            $this->reset('provi', 'product_name', 'option', 'last_cost');
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al guardar el precio del provedor",
                'component' => 'app\Http\Livewire\Providers\Providers.php',
                'function' => "buyAutomatic",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al guardar el precio del proveedor");   
        }
    }


    public function buy() {
        try {
            // $this->product_name->provider_id = $this->provi;
            // $this->product_name->last_price = $this->last_cost;
            // $this->product_name->save();
            $this->dispatchBrowserEvent('success', 'Datos de compra guardados correctamente');
            $this->reset('provi', 'product_name', 'option', 'last_cost');
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al guardar el precio del provedor",
                'component' => 'app\Http\Livewire\Providers\Providers.php',
                'function' => "buy",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al guardar el precio del proveedor");   
        }
    }
}
