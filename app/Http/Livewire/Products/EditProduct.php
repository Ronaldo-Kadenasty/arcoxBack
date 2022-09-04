<?php

namespace App\Http\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use App\Models\Providers as Provider;
use Livewire\Component;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;
use Throwable;

class EditProduct extends Component
{
    use WithFileUploads;

    public $product, $name, $description, $stock, $barcode, $net_cost, $price, $category_id, $image, $tempImg, $provider_id;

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

    public function mount($product_id) { 
        $this->product = Product::where('id', $product_id)->first();
        $this->name = $this->product->name;
        $this->description = $this->product->description;
        $this->stock = $this->product->stock;
        $this->barcode = $this->product->barcode;
        $this->net_cost = $this->product->net_cost;
        $this->price = $this->product->price;
        $this->category_id = $this->product->category_id;
        $this->image = $this->product->image;
        $this->tempImg = $this->product->image;
        $this->provider_id = $this->product->provider_id;
    }

    public function render()
    {
        $categories =  Category::all();
        $providers = Provider::all();
        return view('livewire.products.edit-product', compact('categories', 'providers'));
    }

    public function update() {
        $this->validate([
            'name' => 'required',
            'description' => 'required',
            'stock' => 'required',
            'barcode' => 'required',
            'net_cost' => 'required',
            'price' => 'required',
            'category_id' => 'required',
            // 'provider_id' => 'required',
        ]);

        try {
            $this->product->slug = Str::slug($this->name);
            $this->product->name = $this->name;
            $this->product->description = $this->description;
            $this->product->stock = $this->stock;
            $this->product->barcode = $this->barcode;
            $this->product->net_cost = $this->net_cost;
            $this->product->price = $this->price;
            $this->product->category_id = $this->category_id;
            $this->product->provider_id = $this->provider_id;

            if($this->image != $this->product->image) { 
                if(isset($this->image)) {
                    $file = $this->image;
                    $fileExtension = $file->getClientOriginalExtension();
                    $filename = date("Ymd-hisa.").$fileExtension;
    
                    $this->image->storeAs('images_products/', $filename);
    
                    if($this->tempImg != null) {
                        if(file_exists($this->tempImg)) {
                            unlink($this->tempImg);
                        }
                    }
    
                    $this->product->image = 'images_products/'.$filename;
                   
                }  
            }
    
            $this->product->update();
            
            return redirect('products');

        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al editar un producto",
                'component' => 'app\Http\Livewire\Products\EditProduct.php',
                'function' => "update",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al editar un producto");   
        }
        
    }
}
