<?php

namespace App\Http\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use Livewire\Component;
use Livewire\WithPagination;

class Products extends Component
{
    use WithPagination;
     
    protected $paginationTheme = 'bootstrap';

    public $category_id, $product;

    public function render()
    {
        $products = Product::with('category', 'losses', 'piece', 'package', 'provider')->where( function($query) {
            if($this->category_id) {
                $query->where('category_id', $this->category_id);
            }
            
        })->where( function($query) {
            if($this->product) {
                $query->where('name', 'LIKE', '%' . $this->product . '%');
            }
        })->latest('id')->paginate(15);
        $categories = Category::get();
        return view('livewire.products.products', compact('products', 'categories'));
    }

    public function resetFilters() {
        $this->reset('category_id', 'product');
    }
}
