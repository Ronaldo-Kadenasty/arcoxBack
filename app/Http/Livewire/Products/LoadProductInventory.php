<?php

namespace App\Http\Livewire\Products;

use App\Models\CargoDetail;
use App\Models\Product;
use App\Models\Providers;
use App\Models\Setting;
use App\Models\Udv;
use App\Models\UdvProduct;
use Livewire\Component;
use Darryldecode\Cart\Facades\CartFacade as Cart;
use Illuminate\Support\Facades\DB;
use Throwable;


class LoadProductInventory extends Component
{
    protected $listeners = ['updateComponent' => '$refresh'];

    protected $messages = [
        'provider_id.required' => 'El proveedor es requerido.',
        'bills.required' => 'El costo del flete es requerido.',
    ];
    
    public $total, $itemsQuantity, $bills, $provider_id;

    public function mount() {
        $this->clearCart();  
        $this->total = 0;
        $this->itemsQuantity = 0;    
    }

    public function render()
    {
        $providers = Providers::all();
        $cart = Cart::getContent()->sortBy('name');
        $products = Product::get();
        return view('livewire.products.load-product-inventory', compact('cart', 'providers', 'products'));
    }

    public function ScanName($name, $cant = 1) {
        $this->dispatchBrowserEvent('resetCodeLoadProductInventory');

        $product = Product::where('name', $name)->first();

        if($product == null || empty($product)) {
            $this->dispatchBrowserEvent('warning', 'El producto no esta registrado, registrelo');
        } else {
            if($this->InCart($product->id)) {
                $cart = Cart::get($product->id);
                $this->increaseQuantity($product->id, $cart->price);
                return;
            }

            Cart::add($product->id, $product->name, 0, $cant, array(
                'image' => $product->image,
            ));

            $this->total = Cart::getTotal();
            $this->itemsQuantity = Cart::getTotalQuantity();

            $this->dispatchBrowserEvent('success', 'Producto agregado');
        }
    }

    public function ScanCode($barcode, $cant = 1) {
        $this->dispatchBrowserEvent('resetCodeLoadProductInventory');

        $product = Product::where('barcode', $barcode)->first();

        if($product == null || empty($product)) {
            $this->dispatchBrowserEvent('warning', 'El producto no esta registrado, registrelo');
        } else {
            if($this->InCart($product->id)) {
                $cart = Cart::get($product->id);
                $this->increaseQuantity($product->id, $cart->price);
                return;
            }

            Cart::add($product->id, $product->name, 0, $cant, array(
                'image' => $product->image,
            ));

            $this->total = Cart::getTotal();
            $this->itemsQuantity = Cart::getTotalQuantity();

            $this->dispatchBrowserEvent('success', 'Producto agregado');
        }
    }

    public function InCart($productId) {
        $exist = Cart::get($productId);

        if($exist) {
            return true;
        } else {
            return false;
        }
    }

    public function increaseQuantity($productId, $price ,$cant = 1) {
        $title = '';
        $product = Product::find($productId);
        $exist = Cart::get($productId);
       
        if($exist) {
            $title = 'Cantidad actualizada';
        } else {
            $title = 'Producto agregado';
        }

        Cart::add($product->id, $product->name, $price, $cant, array(
            'image' => $product->image,
        ));
    
        $this->total = Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();

        $this->dispatchBrowserEvent('success', $title);
    }

    public function updatePrice($productId, $cost) {
        $product = Product::find($productId);
        $exist = Cart::get($productId);
       
        if($exist) {
            $title = 'Cantidad actualizada';
        } else {
            $title = 'Producto agregado';
        }

        Cart::update($product->id, array(
            'price' => $cost, // new item price, price can also be a string format like so: '98.67'
        ));
    
        $this->total = Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();

        $this->dispatchBrowserEvent('success', $title);
          
    }
    public function updateQuantity($productId, $price, $cant = 1) {
        $title = '';
        $product = Product::find($productId);
        $exist = Cart::get($productId);


        if($exist) {
            $title = 'Cantidad actualizada';
        } else {
            $title = 'Producto agregado';
        }

        $this->removeItem($productId);

        if($cant > 0) {
            Cart::add($product->id, $product->name, $price, $cant, array(
                'image' => $product->image,
            ));
            $this->total = Cart::getTotal();
            $this->itemsQuantity = Cart::getTotalQuantity();

            $this->dispatchBrowserEvent('success', $title);   
        }
    }

    public function removeItem($productId) {
        Cart::remove($productId);
        $this->total = Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();
        $this->emit('success', 'Producto eliminado');
    }
  
    public function decreaseQuantity($productId, $price) {
        $item = Cart::get($productId);
        $product = Product::find($productId);
        Cart::remove($productId);

        $newQuantity = ($item->quantity) - 1;

        if($newQuantity > 0) {
            Cart::add($item->id, $item->name, $price, $newQuantity, array(
                'image' => $product->image,
            ));
        }

        $this->total = Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();
        $this->dispatchBrowserEvent('success', 'Producto eliminado');
    }

    public function clearCart() {
        Cart::clear();
        $this->total = 0;
        $this->itemsQuantity = 0;

        $this->dispatchBrowserEvent('success', 'Carrito vacio');
    }

     public function loadInventory() {
        $this->validate([
            'provider_id' => 'required',
            'bills' => 'required',
        ]);

        if($this->total <= 0) {
            $this->dispatchBrowserEvent('warning', 'Agrega productos a cargar');
            return;
        }

        DB::beginTransaction();
     
        try {
            $items = Cart::getContent();
            foreach($items as $item) {  // crea un nuevo producto en el inventario de udv
                $product = Product::find($item->id);

                $piezas_totales = 0;
                if($product->type == 'Paquete') {
                    $piezas_totales = $product->pieces_per_package * $item->quantity;
                } else {
                    $piezas_totales = $item->quantity;
                }

                $precio_total_producto = $item->price * $item->quantity;
                $porcentage_de_flete = (($precio_total_producto * 100) / $this->total);
                $costo_de_flete = (($this->bills * $porcentage_de_flete)/100);
                $costo_neto_producto = ($precio_total_producto + $costo_de_flete) / $piezas_totales;
                $precio_calculado = (($costo_neto_producto * $product->profit_percentage)/100) + $costo_neto_producto;

                $product->stock = $product->stock + $piezas_totales;
                $product->provider_id = $this->provider_id;
                $product->last_price = $item->price;
                
                if($product->type == 'Paquete') {
                    $product->net_cost = $costo_neto_producto * $product->pieces_per_package;
                    $precio_paquete = $precio_calculado * $product->pieces_per_package;
                    if($product->price < $precio_paquete) {
                        $product->price = $precio_paquete;
                        // precio de una pieza del paquete
                        $product->piece->net_cost = $costo_neto_producto;
                        $product->piece->price = $precio_calculado;
                       
                    }

                    $product->piece->stock = $product->piece->stock + $piezas_totales;
                    $product->piece->provider_id = $this->provider_id;
                    $product->piece->last_price = $item->price;
                    $product->piece->save();

                    $product->total_package = $product->total_package + $item->quantity;
                } else {
                    $product->net_cost = $costo_neto_producto;
                    if($product->price < $precio_calculado) {
                        $product->price = $precio_calculado;
                    }
                }

                $product->save();

                CargoDetail::create([
                    'total_expense' => $this->bills,
                    'partial_expense' => $costo_de_flete,
                    'expense_percentage' => $porcentage_de_flete,
                    'total' => ($item->quantity * $product->net_cost),
                    'items' => $item->quantity,
                    'product_id' => $product->id,
                    'udv_id' => null,
                    'provider_id' => $this->provider_id,
                ]);
            }


            DB::commit();

            Cart::clear();
            $this->total = Cart::getTotal();
            $this->itemsQuantity = Cart::getTotalQuantity();
            $this->dispatchBrowserEvent('success', 'Carga registrada con exito');
            return redirect(request()->header('Referer'));
            // $this->dispatchBrowserEvent('print-ticket', ['saleId' => $sale->id]);
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', $th->getMessage());
        }
    }

  
}
