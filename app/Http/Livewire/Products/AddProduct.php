<?php

namespace App\Http\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use Livewire\Component;
use Illuminate\Support\Str;
use Throwable;

class AddProduct extends Component
{
    public $name, $description, $stock, $net_cost, $price, $category_id;
    
    public function render()
    {
        $categories =  Category::all();
        return view('livewire.products.add-product', compact('categories'));
    }

    public function save() {
        try {
            $product = new Product;
            $product->slug = Str::slug($this->name);
            $product->name = $this->name;
            $product->description = $this->description;
            $product->stock = $this->stock;
            $product->net_cost = $this->net_cost;
            $product->price = $this->price;
            $product->category_id = $this->category_id;
            $product->save();

            $product->barcode = $product->id;
            $product->update();
            
            return redirect('products');

        } catch (Throwable $th) {
            dd($th);
        }
        
    }
}
