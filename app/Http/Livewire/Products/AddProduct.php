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

    public $name, $description, $barcode, $category_id, $image, $type, $piece, $pieces_per_package, $profit_percentage;
    
    protected $messages = [
        'name.required' => 'El nombre es requerido.',
        'name.unique' => 'El nombre de este producto ya existe.',
        'description.required' => 'La descripción es requerida.',
        'barcode.required' => 'La código de barras es requerido.',
        'barcode.unique' => 'La código de barras ya existe.',
        'category_id.required' => 'La categoria es requerida.',
        'image.required' => 'La imagen es requerida.',
        'image.image' => 'El archivo debe ser una imagen.',
        'image.mimes' => 'El formato de la imagen debe ser jpeg, jpg o png.',
        'image.max' => 'La imagen debe pesar menos de 1mb.',
        'type.required' => 'El tipo de producto es requerido.',
        'piece.required' => 'La pieza del paquete es requerida.',
        'pieces_per_package.required' => 'Las piezas por paquete son requeridas.',
        'profit_percentage.required' => 'El porcentage de ganancia del producto es requerido.',
    ];

    public function render()
    {
        $categories =  Category::all();
        $providers = Provider::all();
        $products = Product::where('type','piece')->get();
        return view('livewire.products.add-product', compact('categories', 'providers', 'products'));
    }

    public function save() {
        $this->validate([
            'name' => 'required|unique:products',
            'description' => 'required',
            'barcode' => 'required|unique:products',
            'category_id' => 'required',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:500',
            'type' => 'required',
            'profit_percentage' => 'required',
        ]);

        if($this->type == 'package') {
            $this->validate([
                'piece' => 'required',
                'pieces_per_package' => 'required',
            ]);
        }

        try {
            $product = new Product;
            $product->slug = Str::slug($this->name);
            $product->name = $this->name;
            $product->description = $this->description;
            $product->barcode = $this->barcode;
            $product->category_id = $this->category_id;

            if(isset($this->image)) {
                $file = $this->image;
                $fileExtension = $file->getClientOriginalExtension();
                $filename = date("Ymd-hisa.").$fileExtension;

                $this->image->storeAs('images_products/', $filename);
                $product->image = 'images_products/'.$filename;
               
            }   


            $product->type = $this->type;
            $product->profit_percentage = $this->profit_percentage;
            if($this->type == 'package') {
                
                $piece = Product::where('name', $this->piece)->first();
                $product->piece_id = $piece->id;
                $product->pieces_per_package = $this->pieces_per_package;
            } 

            // if($this->type == 'piece') {
            //     $product->stock = $this->stock == null ? 0 : $this->stock;
            // }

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
