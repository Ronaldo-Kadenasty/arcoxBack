<?php

namespace App\Http\Livewire\Sales;

use App\Models\Denomination;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionDetail;
use App\Models\Sale;
use App\Models\SaleDetail;
use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;
use Darryldecode\Cart\Facades\CartFacade as Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;
use Mike42\Escpos\PrintConnectors\FilePrintConnector;
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\CapabilityProfile;
use Mike42\Escpos\Printer;
use Mike42\Escpos\EscposImage;

class Sales extends Component
{
    use WithPagination;

    public $search, $phone, $client;
    public $discount_for_gift_products, $give_away, $gift_products, $total, $itemsQuantity, $efectivo, $change, $name, $discount_for_purchase_quantity, $max_discount_percent, $total_discount;
    
    protected $paginationTheme = 'bootstrap';

    public function mount() {
        $this->max_discount_percent = Promotion::where('code', 'DxC')->first()->discount_percentage;
        $this->clearCart();
        $this->efectivo = 0;
        $this->change = 0;    
        $this->total = 0;
        $this->discount_for_gift_products = 0;
        $this->discount_for_purchase_quantity = 0;
        $this->total_discount = 0;
        $this->give_away = false;
        $this->gift_products = 0;
        $this->itemsQuantity = 0;  
        $this->client = null;  
        $this->phone = null;  
        $this->name = null;
    }

    public function getClient() { // Buscar cliente en el sistema
        try {
            $this->client = User::with(['roles'])->whereHas('roles',function($query) {
                $query->where('name','Client');
            })->where( function($query) {
                if($this->phone) {
                    $query->where('phone', $this->phone);
                }
            })->first();

        

            if($this->client == null) {
                $this->reset('name', 'phone');
                $this->dispatchBrowserEvent('warning', 'Cliente no encontrado');
            } else {
                $this->name = $this->client->name;
                $this->phone = $this->client->phone;
            }
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al obtener al cliente');
            activity()->withProperties([
                'key' => "Error al obtener al cliente",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "getClient",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al obtener al cliente");  
        }
    }

    public function render()
    {
        $cart = Cart::getContent()->sortBy('name');
        $products = Product::get();
        $promotions = PromotionDetail::with(['product', 'promotionProducts', 'promotion'])->whereHas('promotion', function($query) {
            return $query->where('code','!=', 'PxQR');
        })->where('status', true)->get();
        return view('livewire.sales.sales', compact('cart', 'products', 'promotions'));
    }

    public function ACash($value) { // Obtener el cambio
        try {
            $this->efectivo = $value;
            $this->change = $this->efectivo - ($this->total - $this->total_discount);
        } catch(Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al calcular el cambio vuelva a intentarlo');
        }
        
    }

    public function disocuntForPurchaseQuantity($value) { // Descuento por cantidad de compra
        try {
            $this->total_discount =  ($this->total * $value) / 100;
            $this->efectivo = 0;
        } catch(Throwable $th) {
            $this->efectivo = 0;
            $this->total_discount = 0;
        }
    }

    public function resetAmount() {
        $this->change = 0;
        $this->efectivo = 0;
    }

    protected $listener = [
        'scan-code' => 'ScanCode',
        'removeItem',
        'clearCart',
        'saveSale',
    ];

    public function ScanCode($code, $type, $cant = 1) { // Escanear producto
        $this->dispatchBrowserEvent('resetBarcodeInput');
         
        $product = null;
        if($type == 'code') {
            $product = Product::where('barcode', $code)->first();
        } else {
            $product = Product::where('name', $code)->first();
        }

        if($cant == null || empty($cant)) {
            $cant = 1;
        }
       
        if($product == null || empty($product)) {
            $this->dispatchBrowserEvent('warning', 'El producto no esta registrado');
        } else {
           
            if($this->InCart($product->id)) {
           
                $this->increaseQuantity($product->id);
                return;
            }

            if($product->type == 'Paquete' && $product->total_package < 1) {
                $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                return;
            }

            if($product->type == 'Pieza' && $product->stock < 1) {
                $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                return;
            }

            Cart::add($product->id, $product->name, $product->price, $cant, array(
                'image' => $product->image,
                'barcode' => $product->barcode,
            ));


            $this->total = Cart::getTotal() - $this->discount_for_gift_products;

            $this->dispatchBrowserEvent('success', 'Producto agregado');
        }

       
    }

    public function InCart($productId) { // Verificar si un producto ya existe en el carrito
        $exist = Cart::get($productId);

        if($exist) {
            return true;
        } else {
            return false;
        }
    }

    public function increaseQuantity($productId, $cant = 1) { // Incrementar cantidad de x articulo
        try {
            $title = '';
            $product = Product::find($productId);
            $exist = Cart::get($productId);

            if($exist) {
                $title = 'Cantidad actualizada';
            } else {
                $title = 'Producto agregado';
            }

            if($exist) {

                if($product->type == 'Paquete' && $product->total_package < ($cant + $exist->quantity)) {
                    $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                    return;
                }
                
                if($product->type == 'Pieza' && $product->stock < ($cant + $exist->quantity)) {
                    $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                    return;
                }
            }

            Cart::add($product->id, $product->name, $product->price, $cant, array(
                'image' => $product->image,
                'barcode' => $product->barcode,
            ));
        
            $this->total = Cart::getTotal() - $this->discount_for_gift_products;
            $this->itemsQuantity = Cart::getTotalQuantity();

            $this->dispatchBrowserEvent('success', $title);
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al modificar la cantidad del producto');
            activity()->withProperties([
                'key' => "Error al modificar la cant del producto",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "increaseQuantity",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al modificar la cant del producto");  
        }
    }

    public function updateQuantity($productId, $cant = 1) { // Actualizar cantidad de x articulo

        try {
            $title = '';
            $product = Product::find($productId);
            $exist = Cart::get($productId);

            if($exist) {
                $title = 'Cantidad actualizada';
            } else {
                $title = 'Producto agregado';
            }

            if($exist) {
                if($product->type == 'Paquete' && $product->total_package < $cant) {
                    $this->dispatchBrowserEvent('warning', 'Stock insuficiente');
                    return;
                }

                if($product->type == 'Pieza' && $product->stock < $cant) {
                    $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                    return;
                }
            }

            $this->removeItem($productId);

            if($cant > 0) {
                Cart::add($product->id, $product->name, $product->price, $cant, array(
                    'image' => $product->image,
                    'barcode' => $product->barcode,
                ));
                $this->total = Cart::getTotal() - $this->discount_for_gift_products;
                $this->itemsQuantity = Cart::getTotalQuantity();

                $this->dispatchBrowserEvent('success', $title);   
            }
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al modificar la cantidad del producto');
            activity()->withProperties([
                'key' => "Error al modificar la cant del producto",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "updateQuantity",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al modificar la cant del producto");  
        }
    }

    public function removeItem($productId) { // Remover x articulo
        Cart::remove($productId);
        $this->total = Cart::getTotal() - $this->discount_for_gift_products;
        $this->itemsQuantity = Cart::getTotalQuantity();
        $this->emit('success', 'Producto eliminado');
    }
  
    public function decreaseQuantity($productId) { // Quitar x cantidad de x articulo
        try {
            $item = Cart::get($productId);
            $product = Product::find($productId);
            Cart::remove($productId);

            $newQuantity = ($item->quantity) - 1;

            if($newQuantity > 0) {
                Cart::add($item->id, $item->name, $item->price, $newQuantity, array(
                    'image' => $product->image,
                    'barcode' => $product->barcode
                ));
            }

            $this->total = Cart::getTotal() - $this->discount_for_gift_products;
            $this->itemsQuantity = Cart::getTotalQuantity();
            $this->dispatchBrowserEvent('success', 'Producto eliminado');
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al modificar la cantidad del producto');
            activity()->withProperties([
                'key' => "Error al modificar la cant del producto",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "decreaseQuantity",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al modificar la cant del producto");  
        }
    }

    public function clearCart() { // Limpiar carrito
        Cart::clear();
        $this->efectivo = 0;
        $this->change = 0;
        $this->total = 0;
        $this->discount_for_gift_products = 0;
        $this->total_discount = 0;
        $this->discount_for_purchase_quantity = 0;
        $this->give_away = false;
        $this->gift_products = 0;
        $this->itemsQuantity = 0;

        $this->dispatchBrowserEvent('success', 'Carrito vacio');
    }

     public function saveSale() { // Registrar compra

        if($this->discount_for_purchase_quantity > $this->max_discount_percent) {
            $this->dispatchBrowserEvent('warning', 'El pocentage maximo de descuento por venta es: '.$this->max_discount_percent.'%');
            return;
        }

        if($this->total <= 0) {
            $this->dispatchBrowserEvent('warning', 'Agrega productos a la venta');
            return;
        }

        if($this->efectivo <= 0) {
            $this->dispatchBrowserEvent('warning', 'Ingrese el efectivo');
            return;
        }
        
        if($this->total > $this->efectivo) {
            $this->dispatchBrowserEvent('warning', 'El efectivo debe ser mayor o igual al total');
            return;
        }

        DB::beginTransaction();
     
        try {

            $sale = Sale::create([
                'total_before_discounts' => Cart::getTotal(),
                'total' => $this->total - $this->total_discount,
                'items' => Cart::getTotalQuantity(),
                'cash' => $this->efectivo,
                'change' => $this->change,
                'give_away' => $this->give_away,
                'discount_for_gift_products' => $this->discount_for_gift_products,
                'discount_for_purchase_quantity' => $this->total_discount,
                'gift_products' => $this->gift_products,
                'client_id' => $this->client == null ? null : $this->client->id,
                'seller_id' => Auth::user()->id,
            ]);

            if($sale) {
                $items = Cart::getContent();
                foreach($items as $item) {
                    SaleDetail::create([
                        'price' => $item->price,
                        'quantity' => $item->quantity,
                        'product_id' => $item->id,
                        'sale_id' => $sale->id,
                    ]);

                    $product = Product::find($item->id);
                    if($product->type == 'Paquete') {
                        $total_package = $product->total_package - $item->quantity; 
                        $stock = $product->stock - ($item->quantity * $product->pieces_per_package);

                        $product->total_package = $total_package; 
                        $product->stock = $stock;   
                        
                        $product->piece->total_package = $total_package;
                        $product->piece->stock = $stock;
                        $product->piece->save();
                    } else {
                        if($product->package) {
                            $stock = $product->stock - $item->quantity;
                            $package = floor($stock / $product->package->pieces_per_package);

                            $product->total_package = $package; 
                            $product->stock = $stock;

                            $product->package->total_package = $package;
                            $product->package->stock = $stock;
                            $product->package->save();
                        } else {
                            $stock = $product->stock - $item->quantity;
                            $product->stock = $stock;
                        }
                        
                    }

                    $product->save();


                   
                }
            }

            DB::commit();
            Cart::clear();
            $this->print($sale->id);
            // $this->dispatchBrowserEvent('imprimirTicket');
            $this->efectivo = 0;
            $this->change = 0;
            $this->total = Cart::getTotal();
            $this->discount_for_gift_products = 0;
            $this->total_discount = 0;
            $this->discount_for_purchase_quantity = 0;
            $this->give_away = false;
            $this->gift_products = 0;
            $this->itemsQuantity = Cart::getTotalQuantity();
            $this->client = null;
            $this->phone = null;
            $this->dispatchBrowserEvent('success', 'Venta registrada con exito');
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', 'Error al registrar la venta');
            activity()->withProperties([
                'key' => "Error al guardar la venta",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "saveSale",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al guardar la venta");   
        }
    }


    public function print($sale_id) { // Imprimir ticket
        try {
            $sale = Sale::where('id',$sale_id)->first();
            $saleDetails  = SaleDetail::with('product')->where('sale_id', $sale->id)->get();
            $total = 0;
            $connector = new WindowsPrintConnector("ECMP2");
            $printer = new Printer($connector);

            $printer->text("\n\n");

            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text("DISTRIBUIDORA ARCOX" . "\n\n");

            $printer->setJustification(Printer::JUSTIFY_RIGHT);
            $printer->text(date("Y-m-d H:i:s") . "\n\n");

            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text("Atendio: " . Auth::user()->name . "\n\n");

            if($this->name) { // Cliente
                $printer->setJustification(Printer::JUSTIFY_LEFT);
                $printer->text("Cliente: " . $this->name . "\n\n");
            }

            foreach ($saleDetails as $product) {   // Productos 
                $total = ($product->quantity * $product->price) - $product->discount_for_gift_products;

                $printer->setJustification(Printer::JUSTIFY_LEFT);
                $printer->text($product->quantity . " x " . $product->price . " " . $product->product->name . "\n");

                $printer->setJustification(Printer::JUSTIFY_RIGHT);
                $printer->text(' $' . $total . "\n");
            }

            $printer->text("\n");
            $printer->setJustification(Printer::JUSTIFY_RIGHT);
            if($sale->give_away || $sale->discount_for_purchase_quantity > 0) {
                $printer->text('Total sin descuentos: $' . $sale->total_before_discounts . "\n");
            }
            
            if($sale->give_away) {
                $printer->text('Descuento prod. regalado: $' . $sale->discount_for_gift_products . "\n");
                $printer->text('Articulos regalados: ' . $sale->gift_products . "\n");
            }

            if($sale->discount_for_purchase_quantity > 0) {
                $printer->text('Descuento de compra: $' . $sale->discount_for_purchase_quantity . "\n");
            }
            
            $printer->text('Total a pagar: $' . $sale->total . "\n");
            $printer->text('Efectivo: $' . $this->efectivo . "\n");
            $printer->text('Cambio: $' . $this->change . "\n\n\n\n");
         
            $printer->cut();
            $printer->close();
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al imprimir el ticket');
            activity()->withProperties([
                'key' => "Error al imprimir el ticket",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "print",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al imprimir el ticket");  
        }
    }


    public function addPromotion($promotionDetailId) { // Aplicar tipo de promoción 
        try {
            $promotionDetail = PromotionDetail::with(['promotion', 'promotionProducts', 'product'])->where('id',$promotionDetailId)->first();
            switch ($promotionDetail->promotion->code) {
                case 'CPxP':
                    $this->cpxp($promotionDetail->product_id, $promotionDetail->id);
                    break;
                case 'CxP':
                    $this->cxp($promotionDetail->product_id, $promotionDetail->id);
                    break;
                
                default:
                    # code...
                    break;
            }
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al validar el tipo de promoción');
            activity()->withProperties([
                'key' => "Error al validar el tipo de promoción",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "addPromotion",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al validar el tipo de promoción");  
        }

    }

    public function cpxp($productId, $promotionDetailId) { // Promocion Cantidad de productos regala productos
        try {
            $promotionDetail = PromotionDetail::with(['promotion', 'promotionProducts', 'product'])->where('id',$promotionDetailId)->first();
            $items = Cart::get($productId);
            if($items != null) {
                $total = floor($items['quantity'] / $promotionDetail->total_items);
                if($total <= 0) {
                    return $this->dispatchBrowserEvent('warning', 'La promoción no aplica en esta compra');
                }
            
                for($i = 1; $i <= $total; $i++) {
                    foreach ($promotionDetail->promotionProducts as $giftProduct) {
                        $giftItem = Cart::get($giftProduct->product_id);
                    
                        if($giftItem != null) {
                            if($giftItem['quantity'] >= ($promotionDetail->promotionProducts->count() * $total)) {
                                return $this->dispatchBrowserEvent('warning', 'La promoción ya fue aplicada');
                            }

                            if($giftProduct->product->type == 'Paquete' && $giftProduct->product->total_package < $giftItem['quantity']) {
                                $this->dispatchBrowserEvent('warning', 'Stock insuficiente');
                                return;
                            }
                
                            if($giftProduct->product->type == 'Pieza' && $giftProduct->product->stock < $giftItem['quantity']) {
                                $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                                return;
                            }
                        }
        
                        Cart::add($giftProduct->product->id, $giftProduct->product->name, $giftProduct->product->price, 1, array(
                            'image' => $giftProduct->product->image,
                            'barcode' => $giftProduct->product->barcode,
                        ));

                        $this->give_away = true;
                        $this->discount_for_gift_products = $this->discount_for_gift_products + $giftProduct->product->price;
                        $this->gift_products = $this->gift_products + 1;
                    }
                }

                $this->total = Cart::getTotal() - $this->discount_for_gift_products;
        
            } else {
                return $this->dispatchBrowserEvent('warning', 'La promoción no aplica en esta compra');
            }
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al aplicar la promoción');
            activity()->withProperties([
                'key' => "Error al aplicar la promoción",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "cpxp",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al aplicar la promoción");  
        }

    }

    public function cxp($productId, $promotionDetailId) { // Promoción Cantidad de compra regala producto
        try {
            $promotionDetail = PromotionDetail::with(['promotion', 'promotionProducts', 'product'])->where('id',$promotionDetailId)->first();
            if(Cart::getTotal() >= $promotionDetail->amount) {
                foreach ($promotionDetail->promotionProducts as $giftProduct) {
                    $items = Cart::get($giftProduct->product_id);
                    if($items != null) {
                        if($giftProduct->product->type == 'Paquete' && $giftProduct->product->total_package < $items['quantity']) {
                            $this->dispatchBrowserEvent('warning', 'Stock insuficiente');
                            return;
                        }
            
                        if($giftProduct->product->type == 'Pieza' && $giftProduct->product->stock < $items['quantity']) {
                            $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                            return;
                        }
                    }

                    Cart::add($giftProduct->product->id, $giftProduct->product->name, $giftProduct->product->price, 1, array(
                        'image' => $giftProduct->product->image,
                        'barcode' => $giftProduct->product->barcode,
                    ));

                    $this->give_away = true;
                    $this->discount_for_gift_products = $this->discount_for_gift_products + $giftProduct->product->price;
                    $this->gift_products = $this->gift_products + 1;
                }

                $this->total = Cart::getTotal() - $this->discount_for_gift_products;
                $this->dispatchBrowserEvent('success', 'Se aplico la promoción');
            } else {
                return $this->dispatchBrowserEvent('warning', 'La promoción no aplica en esta compra');
            }
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al aplicar la promoción');
            activity()->withProperties([
                'key' => "Error al aplicar la promoción",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "cxp",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al aplicar la promoción");  
        }

        
    }

}
