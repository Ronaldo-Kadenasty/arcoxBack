<?php

namespace App\Http\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use Livewire\Component;
use Illuminate\Support\Str;
use Throwable;

class EditProduct extends Component
{
    public $product;
    public $name, $description, $stock, $barcode, $net_cost, $price, $category_id;

    public function mount($product_id) { 
        $this->product = Product::where('id', $product_id)->first();
        $this->name = $this->product->name;
        $this->description = $this->product->description;
        $this->stock = $this->product->stock;
        $this->barcode = $this->product->barcode;
        $this->net_cost = $this->product->net_cost;
        $this->price = $this->product->price;
        $this->category_id = $this->product->category_id;
    }

    public function render()
    {
        $categories =  Category::all();
        return view('livewire.products.edit-product', compact('categories'));
    }


    public function update() {
        try {
            $this->product->slug = Str::slug($this->name);
            $this->product->name = $this->name;
            $this->product->description = $this->description;
            $this->product->stock = $this->stock;
            $this->product->net_cost = $this->net_cost;
            $this->product->price = $this->price;
            $this->product->category_id = $this->category_id;
            $this->product->update();
            
            return redirect('products');

        } catch (Throwable $th) {
            dd($th);
        }
        
    }
}
