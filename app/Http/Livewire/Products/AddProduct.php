<?php

namespace App\Http\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use App\Models\Providers as Provider;
use Livewire\Component;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;
use Throwable;

class AddProduct extends Component
{
    use WithFileUploads;

    public $name, $description, $stock, $barcode, $net_cost, $price, $category_id, $image, $provider_id;
    
    protected $messages = [
        'name.required' => 'El nombre es requerido.',
        'description.required' => 'La descripción es requerida.',
        'stock.required' => 'La cantidad es requerida.',
        'barcode.required' => 'La código de barras es requerido.',
        'net_cost.required' => 'El costo neto es requerido.',
        'price.required' => 'El precio es requerido.',
        'category_id.required' => 'La categoria es requerida.',
        'image.required' => 'La imagen es requerida.',
        'provider_id.required' => 'El proveedor es requerido.',
    ];

    public function render()
    {
        $categories =  Category::all();
        $providers = Provider::all();
        return view('livewire.products.add-product', compact('categories', 'providers'));
    }

    public function save() {
        $this->validate([
            'name' => 'required',
            'description' => 'required',
            'stock' => 'required',
            'barcode' => 'required',
            'net_cost' => 'required',
            'price' => 'required',
            'category_id' => 'required',
            'image' => 'required',
            // 'provider_id' => 'required',
        ]);

        try {
            $product = new Product;
            $product->slug = Str::slug($this->name);
            $product->name = $this->name;
            $product->description = $this->description;
            $product->stock = $this->stock;
            $product->barcode = $this->barcode;
            $product->net_cost = $this->net_cost;
            $product->price = $this->price;
            $product->category_id = $this->category_id;
            $product->provider_id = $this->provider_id;

            if(isset($this->image)) {
                $file = $this->image;
                $fileExtension = $file->getClientOriginalExtension();
                $filename = date("Ymd-hisa.").$fileExtension;

                $this->image->storeAs('images_products/', $filename);
                $product->image = 'images_products/'.$filename;
               
            }   

            $product->save();
            
            return redirect('products');

        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al crear un producto",
                'component' => 'app\Http\Livewire\Products\AddProduct.php',
                'function' => "save",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al crear un producto");   
        }
        
    }
}
