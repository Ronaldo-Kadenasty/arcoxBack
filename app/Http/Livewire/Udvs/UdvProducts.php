<?php

namespace App\Http\Livewire\Udvs;

use App\Models\CargoDetail;
use App\Models\Product;
use App\Models\Udv;
use App\Models\UdvProduct;
use Livewire\Component;
use Darryldecode\Cart\Facades\CartFacade as Cart;
use Illuminate\Support\Facades\DB;
use Throwable;

class UdvProducts extends Component
{
    protected $listeners = ['updateComponent' => '$refresh'];

    public $udv, $total, $itemsQuantity, $search = '';

    public function mount($udv_id) {
        $this->udv = Udv::with('products')->where('id', $udv_id)->first();

        if($this->udv->products->isNotEmpty()) {
            Cart::clear();
            foreach($this->udv->products as $udvproduct) {
                Cart::remove($udvproduct->old_product_id);
                if($udvproduct->stock > 0) {
                    Cart::add($udvproduct->old_product_id, $udvproduct->name, $udvproduct->price, $udvproduct->stock, array(
                        'image' => $udvproduct->image,
                        'barcode' => $udvproduct->barcode,
                        'udv_max_stock' => $udvproduct->udv_max_stock,
                    ));
                }

            }

        } else {
            $this->clearCart();
        }

        $this->total = Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();


    }

    public function updateCartFromDatabase() {
        $this->udv->refresh(); // Recargar la relación de productos
        Cart::clear();

        if ($this->udv->products->isNotEmpty()) {
            foreach ($this->udv->products as $udvproduct) {
                Cart::remove($udvproduct->old_product_id);
                if ($udvproduct->stock > 0) {
                    Cart::add($udvproduct->old_product_id, $udvproduct->name, $udvproduct->price, $udvproduct->stock, array(
                        'image' => $udvproduct->image,
                        'barcode' => $udvproduct->barcode,
                        'udv_max_stock' => $udvproduct->udv_max_stock,
                    ));
                }
            }
        } else {
            $this->clearCart();
        }

        $this->total = Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();
    }


    public function render()
    {
        $cart = Cart::getContent()->sortBy('name');
        $products = Product::get();

        if ($this->search !== '') {
            $cart = $cart->filter(function ($item) {
                return stripos($item->name, $this->search) !== false;
            });
        }

        return view('livewire.udvs.udv-products', compact('cart', 'products'));
    }

    public function ScanCode($code, $type, $cant = 1) {
        $this->dispatchBrowserEvent('resetCodeUdvInput');
        $product = $type == 'code' ? Product::where('barcode', $code)->first() : Product::where('name', $code)->first();

        if($product == null || empty($product)) {
            $this->dispatchBrowserEvent('warning', 'El producto no esta registrado');
        } else {
            if($this->InCart($product->id)) {
                $this->increaseQuantity($product->id);
                return;
            }

            Cart::add($product->id, $product->name, $product->price, $cant, array(
                'image' => $product->image,
                'barcode' => $product->barcode,
                'udv_max_stock' => $product->udv_max_stock,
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


    /** Validaciones de inventario para carga de la UDV */
    public function validations($productId, $cant, $function) {
        $product = Product::find($productId); //Producto almacen general
        $cart = Cart::get($productId); //Carrito
        $cartquantity = $cart->quantity;
        $udvProduct = UdvProduct::where('old_product_id', $product->id)->where('udv_id', $this->udv->id)->first(); //Producto en UDV
        $is_valid = true;
        $title = '';

        if($function == 'decreaseQuantity') {
            if($cart) {  // existe en el carrito
                if($udvProduct != null) { //existe en bd
                    if($cartquantity <= $udvProduct->stock) {
                        $this->dispatchBrowserEvent('warning', 'No puedes remover stock existente');
                        $is_valid = false;
                    }
                }

            }
        }

        if($function == 'updateQuantity') {
            if($udvProduct == null || empty($udvProduct)) { // no se ha guardo en bd
                if($cant >= $product->udv_max_stock) {
                    $this->dispatchBrowserEvent('warning', 'El Stock permitido de este producto es: ' . $product->udv_max_stock);
                    $is_valid = false;
                }

                if($cart) {  // existe en el carrito
                    $title = 'Cantidad actualizada';
                    if($product->type == 'Paquete' && $product->total_package < $cant) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                    if($product->type == 'Pieza' && $product->stock < $cant) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                } else { // es nuevo en el carrito
                    $title = 'Producto agregado';
                    if($product->type == 'Paquete' && $product->total_package < $cant) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                    if($product->type == 'Pieza' && $product->stock < $cant) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                }


            } else { // esta guardado en la bd
                if($cant >= $udvProduct->udv_max_stock) {
                    $this->dispatchBrowserEvent('warning', 'El Stock permitido de este producto es: ' . $product->udv_max_stock);
                    $is_valid = false;
                }

                if($cant < $udvProduct->stock) {
                    $this->dispatchBrowserEvent('warning', 'No puedes remover stock existente');
                    return array(
                        'title' => $title,
                        'is_valid' => false
                    );
                }

                if($cart) {  // tiene stock disponible en bd
                    $title = 'Cantidad actualizada';
                    if($product->type == 'Paquete' && $product->total_package < ($cant - $udvProduct->stock)) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                    if($product->type == 'Pieza' && $product->stock < ($cant - $udvProduct->stock)) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                } else { // no tiene stock disponible en bd
                    $title = 'Producto agregado';

                    if($product->type == 'Paquete' && $product->total_package < $cant) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                    if($product->type == 'Pieza' && $product->stock < $cant) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                }


            }
        }


        if($function == 'increaseQuantity') {
            if($udvProduct == null || empty($udvProduct)) { // no se ha guardo en bd
                if($cartquantity >= $product->udv_max_stock) {
                    $this->dispatchBrowserEvent('warning', 'El Stock permitido de este producto es: ' . $product->udv_max_stock);
                    $is_valid = false;
                }

                if($cart) {  // existe en el carrito
                    $title = 'Cantidad actualizada';
                    if($product->type == 'Paquete' && $product->total_package < ($cartquantity + $cant)) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                    if($product->type == 'Pieza' && $product->stock < ($cartquantity + $cant)) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                } else { // es nuevo en el carrito
                    $title = 'Producto agregado';
                    if($product->type == 'Paquete' && $product->total_package < $cant) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                    if($product->type == 'Pieza' && $product->stock < $cant) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                }


            } else { // esta guardado en la bd
                if($cartquantity >= $udvProduct->udv_max_stock) {
                    $this->dispatchBrowserEvent('warning', 'El Stock permitido de este producto es: ' . $product->udv_max_stock);
                    $is_valid = false;
                }

                if($cart) {  // tiene stock disponible en bd
                    $title = 'Cantidad actualizada';
                    if($product->type == 'Paquete' && $product->total_package < (($cartquantity + $cant ) - $udvProduct->stock)) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                    if($product->type == 'Pieza' && $product->stock < (($cartquantity + $cant ) - $udvProduct->stock)) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                } else { // no tiene stock disponible en bd
                    $title = 'Producto agregado';

                    if($product->type == 'Paquete' && $product->total_package < $cant) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                    if($product->type == 'Pieza' && $product->stock < $cant) {
                        $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                        $is_valid = false;
                    }

                }


            }
        }


        return array(
            'title' => $title,
            'is_valid' => $is_valid
        );
    }

    /** Incrementar stock */
    public function increaseQuantity($productId, $cant = 1) {
        $product = Product::find($productId); //Producto almacen general

        if (!$product) {
            $this->dispatchBrowserEvent('error', 'Producto no encontrado');
            return;
        }

        $validations = $this->validations($productId, (int)$cant, 'increaseQuantity'); //Validaciones para carga de producto

        if($validations['is_valid']) {
            Cart::add($product->id, $product->name, $product->price, (int)$cant, array(
                'image' => $product->image,
                'barcode' => $product->barcode,
                'udv_max_stock' => $product->udv_max_stock,
                'modified' => true,
            ));

            $this->total = Cart::getTotal();
            $this->itemsQuantity = Cart::getTotalQuantity();

            $this->dispatchBrowserEvent('success', $validations['title']);
        }
    }

    public function updateMaxStock($productId, $cant = 10) {
        $product = Product::find($productId);
        $udvProduct = UdvProduct::where('old_product_id', $productId)->where('udv_id', $this->udv->id)->first();;
        if($udvProduct != null) {
            $udvProduct->udv_max_stock = (int)$cant;
            $udvProduct->update();
        }
        $product->udv_max_stock = (int)$cant;
        $product->update();
        $this->dispatchBrowserEvent('success', 'Se actualizo el Max Stock de ' . $product->name);


    }

    public function updateQuantity($productId, $cant = 1) {
        // $item = Cart::get($productId);
        $product = Product::find($productId);
        // if (!$item || !$product) {
        if (!$product) {
            $this->dispatchBrowserEvent('error', 'Producto no encontrado');
            return;
        }

        // Guardar cantidad anterior en caso de querer quitar stock existente manualmente
        // $previousQuantity = $item->quantity;


        $validations = $this->validations($productId, (int)$cant, 'updateQuantity'); //Validaciones para carga de producto

        if($validations['is_valid'])  {
            Cart::remove($productId);
            $this->total = Cart::getTotal();
            $this->itemsQuantity = Cart::getTotalQuantity();

            if((int)$cant > 0) {
                Cart::add($product->id, $product->name, $product->price, (int)$cant, array(
                    'image' => $product->image,
                    'barcode' => $product->barcode,
                    'udv_max_stock' => $product->udv_max_stock,
                    'modified' => true,
                ));
                $this->total = Cart::getTotal();
                $this->itemsQuantity = Cart::getTotalQuantity();

                $this->dispatchBrowserEvent('success', $validations['title']);
            }
        } // else {
        //     Cart::update($productId, [
        //         'quantity' => [
        //             'relative' => false, // Indica que el valor es absoluto, no relativo
        //             'value' => $previousQuantity, // Este valor reemplazará la cantidad actual
        //         ],
        //         'attributes' => [
        //             'image' => $product->image,
        //             'barcode' => $product->barcode,
        //             'udv_max_stock' => $product->udv_max_stock,
        //         ],
        //     ]);
        // }



    }

    public function removeItem($productId) {

        $udvProduct = UdvProduct::where('old_product_id', $productId)->where('udv_id', $this->udv->id)->first(); //Producto en UDV

        if($udvProduct == null || empty($udvProduct)) {
            Cart::remove($productId);
            $this->total = Cart::getTotal();
            $this->itemsQuantity = Cart::getTotalQuantity();
            $this->emit('success', 'Producto eliminado');
        } else {
            $this->dispatchBrowserEvent('warning', 'No puedes remover stock existente');
        }

    }

    public function decreaseQuantity($productId) {
        $item = Cart::get($productId);
        $product = Product::find($productId);

        if (!$product) {
            $this->dispatchBrowserEvent('error', 'Producto no encontrado');
            return;
        }

        $validations = $this->validations($productId, null, 'decreaseQuantity'); //Validaciones para carga de producto

        if($validations['is_valid'])  {
            Cart::remove($productId);
            $newQuantity = ($item->quantity) - 1;


            if($newQuantity > 0) {
                Cart::add($item->id, $item->name, $item->price, $newQuantity, array(
                    'image' => $product->image,
                    'barcode' => $product->barcode,
                    'udv_max_stock' => $product->udv_max_stock,
                    'modified' => true,
                ));
            }

            $this->total = Cart::getTotal();
            $this->itemsQuantity = Cart::getTotalQuantity();
            $this->dispatchBrowserEvent('success', 'Producto eliminado');
        }


    }

    public function clearCart() {
        if($this->udv->products->isNotEmpty()) {
            $this->dispatchBrowserEvent('success', 'Carrito restaurado');
            return redirect(request()->header('Referer'));
        } else {
            Cart::clear();
            $this->total = 0;
            $this->itemsQuantity = 0;

            $this->dispatchBrowserEvent('success', 'Carrito vacio');
        }
    }

     public function loadUdv() {
        if($this->total <= 0) {
            $this->dispatchBrowserEvent('warning', 'Agrega productos a la venta');
            return;
        }

        DB::beginTransaction();

        try {
            $items = Cart::getContent()->filter(function ($item) {
                return isset($item->attributes['modified']) && $item->attributes['modified'] === true;
            });

            if ($items->isEmpty()) {
                $this->dispatchBrowserEvent('warning', 'No has modificado el stock de ningun producto');
                return;
            }

            if($this->udv->products->isNotEmpty()) { // actualiza un producto en el inventario de udv
                foreach($items as $item) {
                    $product = Product::find($item->id);
                    if (!$product) {
                        $this->dispatchBrowserEvent('error', 'Producto no encontrado');
                        return;
                    }

                    $old_item = UdvProduct::where('barcode', $item->attributes->barcode)->where('udv_id', $this->udv->id)->first();
                    if($old_item == null || empty($old_item)) { // no existe el producto y lo crea
                        UdvProduct::create([
                            'old_product_id' => $product->id,
                            'slug' => $product->slug,
                            'name' => $product->name,
                            'description' => $product->description,
                            'stock' => $item->quantity,
                            'udv_max_stock' => $product->udv_max_stock,
                            'barcode' => $product->barcode,
                            'net_cost' => $product->net_cost,
                            'price' => $product->price,
                            // 'total_package' => $total_package,
                            'pieces_per_package' => $product->pieces_per_package,
                            'image' => $product->image,
                            'type' => $product->type == 'Paquete' ? 'package' : 'piece',

                            'piece_barcode' => $product->type == 'Paquete' ? $product->piece->barcode : null,
                            'total_pieces' => $product->type == 'Paquete' ? $item->quantity * $product->pieces_per_package : 0,

                            'piece_id' => $product->piece_id,
                            'category_id' => $product->category_id,
                            'udv_id' => $this->udv->id,
                        ]);

                        if($product->type == 'Paquete') {
                            $total_package = $product->total_package - $item->quantity;
                            $stock = $product->stock - ($item->quantity * $product->pieces_per_package);
                            // dd($total_package, $stock, 'paquete','nuevo');
                            $product->total_package = $total_package;
                            $product->stock = $stock;

                            $product->piece->total_package = $total_package;
                            $product->piece->stock = $stock;
                            $product->piece->save();

                        } else {
                            if($product->package) {
                                $stock = $product->stock - $item->quantity;
                                $package = floor($stock / $product->package->pieces_per_package);
                                // dd($package, $stock, 'pieza de un paquete', 'nuevo');
                                $product->total_package = $package;
                                $product->stock = $stock;

                                $product->package->total_package = $package;
                                $product->package->stock = $stock;
                                $product->package->save();
                            } else {
                                $stock = $product->stock - $item->quantity;
                                // dd($stock, 'pieza sin paquete', 'nuevo');
                                $product->stock = $stock;

                            }

                        }
                        $product->save();

                        CargoDetail::create([
                            'total' => ($item->quantity * $product->price),
                            'items' => $item->quantity,
                            'product_id' => $product->id,
                            'udv_id' => $this->udv->id,
                        ]);

                    } else { // actualiza un producto existente
                        $rest = $item->quantity - $old_item->stock;

                        $old_item->stock = $item->quantity;

                        $old_item->total_pieces = $product->type == 'Paquete' ? $item->quantity * $product->pieces_per_package : 0;

                        $old_item->save();

                        if($product->type == 'Paquete') {
                            $total_package = $product->total_package - $rest;
                            $stock = $product->stock - ($rest * $product->pieces_per_package);
                            // dd($total_package, $stock, 'paquete','existente');
                            $product->total_package = $total_package;
                            $product->stock = $stock;

                            $product->piece->total_package = $total_package;
                            $product->piece->stock = $stock;
                            $product->piece->save();
                        } else {
                            if($product->package) {
                                $stock = $product->stock - $rest;
                                $package = floor($stock / $product->package->pieces_per_package);
                                // dd($package, $stock, 'pieza de un paquete', 'existente');
                                $product->total_package = $package;
                                $product->stock = $stock;

                                $product->package->total_package = $package;
                                $product->package->stock = $stock;
                                $product->package->save();
                            } else {
                                $stock = $product->stock - $rest;
                                // dd($stock, 'pieza sin paquete', 'existente');
                                $product->stock = $stock;
                            }

                        }

                        $product->save();

                        if($rest > 0) { // si se agregaron productos
                            CargoDetail::create([
                                'total' => ($rest * $product->price),
                                'items' => $rest,
                                'product_id' => $product->id,
                                'udv_id' => $this->udv->id,
                            ]);
                        }
                    }

                }
            } else {
                foreach($items as $item) {  // crea un nuevo producto en el inventario de udv
                    $product = Product::find($item->id);
                    UdvProduct::create([
                        'old_product_id' => $product->id,
                        'slug' => $product->slug,
                        'name' => $product->name,
                        'description' => $product->description,
                        'stock' => $item->quantity,
                        'udv_max_stock' => $product->udv_max_stock,
                        'barcode' => $product->barcode,
                        'net_cost' => $product->net_cost,
                        'price' => $product->price,
                        // 'total_package' => $total_package,
                        'pieces_per_package' => $product->pieces_per_package,
                        'image' => $product->image,
                        'type' => $product->type == 'Paquete' ? 'package' : 'piece',

                        'piece_barcode' => $product->type == 'Paquete' ? $product->piece->barcode : null,
                        'total_pieces' => $product->type == 'Paquete' ? $item->quantity * $product->pieces_per_package : 0,

                        'piece_id' => $product->piece_id,
                        'category_id' => $product->category_id,
                        'udv_id' => $this->udv->id,
                    ]);

                    if($product->type == 'Paquete') {
                        $total_package = $product->total_package - $item->quantity;
                        $stock = $product->stock - ($item->quantity * $product->pieces_per_package);
                        // dd($total_package, $stock, 'paquete','nuevo final');
                        $product->total_package = $total_package;
                        $product->stock = $stock;

                        $product->piece->total_package = $total_package;
                        $product->piece->stock = $stock;
                        $product->piece->save();
                    } else {
                        if($product->package) {
                            $stock = $product->stock - $item->quantity;
                            $package = floor($stock / $product->package->pieces_per_package);
                            // dd($package, $stock, 'pieza de un paquete', 'nuevo final');
                            $product->total_package = $package;
                            $product->stock = $stock;

                            $product->package->total_package = $package;
                            $product->package->stock = $stock;
                            $product->package->save();
                        } else {
                            $stock = $product->stock - $item->quantity;
                            // dd($stock, 'pieza sin paquete', 'nuevo final');
                            $product->stock = $stock;
                        }

                    }

                    $product->save();

                    CargoDetail::create([
                        'total' => ($item->quantity * $product->price),
                        'items' => $item->quantity,
                        'product_id' => $product->id,
                        'udv_id' => $this->udv->id,
                    ]);
                }
            }


            DB::commit();

            Cart::clear();
            $this->total = Cart::getTotal();
            $this->itemsQuantity = Cart::getTotalQuantity();
            $this->dispatchBrowserEvent('success', 'Carga registrada con exito');

            // Actualizar el carrito manualmente
            $this->updateCartFromDatabase();
            // return redirect(request()->header('Referer'));
            // $this->dispatchBrowserEvent('print-ticket', ['saleId' => $sale->id]);
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al cargar producto en la Unidad de venta",
                'component' => 'app\Http\Livewire\Udvs\UdvProducts.php',
                'function' => "loadUdv",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al cargar producto en la Unidad de venta");
        }
    }


}
