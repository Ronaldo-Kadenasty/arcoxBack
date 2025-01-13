<?php

namespace App\Http\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use App\Models\UdvProduct;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class Products extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $category_id, $product;

    public function render()
    {
        $products = Product::with('category', 'losses', 'piece', 'package', 'provider')->where(function ($query) {
            if ($this->category_id) {
                $query->where('category_id', $this->category_id);
            }
        })->where(function ($query) {
            if ($this->product) {
                $query->where('name', 'LIKE', '%' . $this->product . '%');
            }
        })->latest('id')->paginate(15);
        $categories = Category::get();
        return view('livewire.products.products', compact('products', 'categories'));
    }

    public function resetFilters()
    {
        $this->reset('category_id', 'product');
    }

    public function deleteProduct($productId)
    {
        DB::beginTransaction();

        try {

            $product = Product::where('id', $productId)->first();

            $udv_products = UdvProduct::where('barcode', $product->barcode)->get();
            foreach ($udv_products as $udv_product) {
                $udv_product->delete();
            }
            $product->delete();
            DB::commit();
            $this->dispatchBrowserEvent('success', 'Producto eliminado del almacen y UDVs');
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', 'Error al eliminar un producto');
            activity()->withProperties([
                'key' => "Error al eliminar un producto",
                'component' => 'app\Http\Livewire\Products\Products.php',
                'function' => "deleteProduct",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al eliminar un producto");
        }
    }
}
