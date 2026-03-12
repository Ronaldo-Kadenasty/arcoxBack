<?php

namespace App\Http\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use App\Models\Providers as Provider;
use App\Models\UdvProduct;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;
use Throwable;

class EditProduct extends Component
{
    use WithFileUploads;

    public $product, $name, $description, $stock, $barcode, $net_cost, $price, $category_id, $image, $tempImg, $profit_percentage;

    protected $messages = [
        'name.required' => 'El nombre es requerido.',
        'name.unique' => 'El nombre de este producto ya existe.',
        'description.required' => 'La descripción es requerida.',
        'stock.required' => 'La cantidad es requerida.',
        'barcode.required' => 'La código de barras es requerido.',
        'barcode.unique' => 'La código de barras ya existe.',
        'price.required' => 'El precio es requerido.',
        'price.numeric' => 'El precio debe ser un numero.',
        'category_id.required' => 'La categoria es requerida.',
        'image.required' => 'La imagen es requerida.',
        'image.image' => 'El archivo debe ser una imagen.',
        'image.mimes' => 'El formato de la imagen debe ser jpeg, jpg o png.',
        'image.max' => 'La imagen debe pesar menos de 1mb.',
        'profit_percentage.required' => 'El porcentage de ganancia del producto es requerido.',
    ];

    public function mount($product_id) {
        $this->product = Product::where('id', $product_id)->first();
        $this->name = $this->product->name;
        $this->description = $this->product->description;
        $this->stock = $this->product->stock;
        $this->barcode = $this->product->barcode;
        $this->net_cost = $this->product->net_cost;
        $this->price = $this->product->price;
        $this->profit_percentage = $this->product->profit_percentage;
        $this->category_id = $this->product->category_id;
        $this->image = $this->product->image;
        $this->tempImg = $this->product->image;
    }

    public function render()
    {
        $categories =  Category::all();
        $providers = Provider::all();
        return view('livewire.products.edit-product', compact('categories', 'providers'));
    }

    public function update() {
        $this->validate([
            'name' => 'required|unique:products,name,'.$this->product->id,
            'description' => 'required',
            'stock' => 'required',
            'barcode' => 'required|unique:products,barcode,'.$this->product->id,
            'price' => 'required|numeric',
            'category_id' => 'required',
            'profit_percentage' => 'required',
        ]);
        DB::beginTransaction();
        try {
            $this->product->slug = Str::slug($this->name);
            $this->product->name = $this->name;
            $this->product->description = $this->description;
            $this->product->stock = $this->stock;
            $this->product->barcode = $this->barcode;
            $this->product->price = $this->price;
            $this->product->profit_percentage = $this->profit_percentage;
            $this->product->category_id = $this->category_id;

            if(!is_string($this->image)) {
                if(isset($this->image)) {
                    $this->validate([
                        'image' => 'image|mimes:jpeg,png,jpg|max:500',
                    ]);

                    $file = $this->image;
                    $fileExtension = $file->getClientOriginalExtension();
                    $filename = date("Ymd-hisa.").$fileExtension;

                    $this->image->storeAs('images_products/', $filename);

                    if($this->tempImg != null) {
                        $oldPath = public_path($this->tempImg);
                        if(file_exists($oldPath)) {
                            unlink($oldPath);
                        }
                    }

                    $this->product->image = 'images_products/'.$filename;

                }
            }

            $this->product->update();

            $udv_products = UdvProduct::where('barcode',$this->product->barcode)->get();
            foreach($udv_products as $udv_product) {
                $udv_product->price = $this->product->price;
                $udv_product->name = $this->product->name;
                $udv_product->slug = Str::slug($this->product->slug);
                $udv_product->description = $this->product->description;
                $udv_product->update();
            }

            DB::commit();

            return redirect('products');

        } catch (Throwable $th) {
            DB::rollBack();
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
