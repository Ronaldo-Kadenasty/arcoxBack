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
    public $appliedPromotions = [];
    
    protected $paginationTheme = 'bootstrap';

    public function mount() {
        $dxc = Promotion::where('code', 'DxC')->first();
        $this->max_discount_percent = $dxc ? (float) $dxc->discount_percentage : 0;
        $this->clearCart();
        $this->efectivo = 0;
        $this->change = 0;    
        $this->total = 0;
        $this->discount_for_gift_products = 0;
        $this->discount_for_purchase_quantity = 0;
        $this->total_discount = 0;
        $this->give_away = false;
        $this->gift_products = 0;
        $this->appliedPromotions = [];
        $this->itemsQuantity = 0;  
        $this->client = null;  
        $this->phone = null;  
        $this->name = null;
    }

    protected function recalculateTotals() {
        $cartTotal = (float) Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();

        if ($this->itemsQuantity <= 0 || $cartTotal <= 0) {
            $this->discount_for_gift_products = 0;
            $this->give_away = false;
            $this->gift_products = 0;
            $this->appliedPromotions = [];
            $this->total = 0;
            $this->total_discount = 0;
            $this->change = 0;
            return;
        }

        if ($this->discount_for_gift_products > $cartTotal) {
            $this->discount_for_gift_products = 0;
            $this->give_away = false;
            $this->gift_products = 0;
            $this->appliedPromotions = [];
        }

        $this->total = max(0, round($cartTotal - (float) $this->discount_for_gift_products, 2));

        $pct = is_numeric($this->discount_for_purchase_quantity) ? (float) $this->discount_for_purchase_quantity : 0;
        if ($pct < 0) {
            $pct = 0;
            $this->discount_for_purchase_quantity = 0;
        }
        $this->total_discount = ($pct > 0 && $pct <= $this->max_discount_percent)
            ? round(($this->total * $pct) / 100, 2)
            : 0;

        $payable = max(0, round($this->total - $this->total_discount, 2));
        $cash = is_numeric($this->efectivo) ? (float) $this->efectivo : 0;
        $this->change = $cash > 0 ? round($cash - $payable, 2) : 0;
    }

    public function getClient() { // Buscar cliente en el sistema
        try {
            $phone = trim((string) $this->phone);
            if ($phone === '') {
                $this->client = null;
                $this->name = null;
                $this->dispatchBrowserEvent('warning', 'Ingresa un teléfono para buscar al cliente');
                return;
            }

            $this->client = User::with(['roles'])->whereHas('roles',function($query) {
                $query->where('name','Client');
            })->where('phone', $phone)->first();

            if($this->client == null) {
                $this->reset('name', 'phone', 'client');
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
            $this->efectivo = is_numeric($value) ? max(0, (float) $value) : 0;
            $this->recalculateTotals();
        } catch(Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al calcular el cambio vuelva a intentarlo');
        }
        
    }

    public function disocuntForPurchaseQuantity($value) { // Descuento por cantidad de compra
        try {
            $pct = is_numeric($value) ? (float) $value : 0;
            if ($pct < 0) {
                $this->discount_for_purchase_quantity = 0;
                $this->total_discount = 0;
                $this->dispatchBrowserEvent('warning', 'El porcentaje de descuento no puede ser negativo');
                $this->recalculateTotals();
                return;
            }
            if ($pct > $this->max_discount_percent) {
                $this->discount_for_purchase_quantity = $this->max_discount_percent;
                $this->dispatchBrowserEvent('warning', 'El porcentaje máximo de descuento por venta es: ' . $this->max_discount_percent . '%');
            } else {
                $this->discount_for_purchase_quantity = $pct;
            }
            $this->efectivo = 0;
            $this->change = 0;
            $this->recalculateTotals();
        } catch(Throwable $th) {
            $this->efectivo = 0;
            $this->change = 0;
            $this->total_discount = 0;
        }
    }

    public function resetAmount() {
        $this->change = 0;
        $this->efectivo = 0;
    }

    protected $listeners = [
        'scan-code' => 'ScanCode',
        'removeItem',
        'clearCart',
        'saveSale',
    ];

    public function ScanCode($code, $type = 'code', $cant = 1) { // Escanear producto
        $this->dispatchBrowserEvent('resetBarcodeInput');
         
        $product = null;
        if($type == 'code') {
            $product = Product::where('barcode', $code)->first();
        } else {
            $product = Product::where('name', $code)->first();
        }

        $cant = max(1, (int) ($cant ?: 1));
       
        if($product == null || empty($product)) {
            $this->dispatchBrowserEvent('warning', 'El producto no esta registrado');
        } else {
           
            if($this->InCart($product->id)) {
           
                $this->increaseQuantity($product->id, $cant);
                return;
            }

            if($product->type == 'Paquete' && $product->total_package < $cant) {
                $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                return;
            }

            if($product->type == 'Pieza' && $product->stock < $cant) {
                $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                return;
            }

            Cart::add($product->id, $product->name, $product->price, $cant, array(
                'image' => $product->image,
                'barcode' => $product->barcode,
            ));

            $this->recalculateTotals();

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
            $cant = max(1, (int) $cant);
            $product = Product::find($productId);
            if (!$product) {
                $this->dispatchBrowserEvent('error', 'Producto no encontrado');
                return;
            }

            $exist = Cart::get($productId);
            $title = $exist ? 'Cantidad actualizada' : 'Producto agregado';
            $newQty = $cant + ($exist ? (int) $exist->quantity : 0);

            if($product->type == 'Paquete' && $product->total_package < $newQty) {
                $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                return;
            }
            
            if($product->type == 'Pieza' && $product->stock < $newQty) {
                $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                return;
            }

            Cart::add($product->id, $product->name, $product->price, $cant, array(
                'image' => $product->image,
                'barcode' => $product->barcode,
            ));
        
            $this->recalculateTotals();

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
            $cant = (int) $cant;
            $product = Product::find($productId);
            if (!$product) {
                $this->dispatchBrowserEvent('error', 'Producto no encontrado');
                return;
            }

            $exist = Cart::get($productId);
            $title = $exist ? 'Cantidad actualizada' : 'Producto agregado';

            if ($cant > 0) {
                if($product->type == 'Paquete' && $product->total_package < $cant) {
                    $this->dispatchBrowserEvent('warning', 'Stock insuficiente');
                    return;
                }

                if($product->type == 'Pieza' && $product->stock < $cant) {
                    $this->dispatchBrowserEvent('warning', 'Stock Insuficiente');
                    return;
                }
            }

            Cart::remove($productId);

            if($cant > 0) {
                Cart::add($product->id, $product->name, $product->price, $cant, array(
                    'image' => $product->image,
                    'barcode' => $product->barcode,
                ));
                $this->dispatchBrowserEvent('success', $title);   
            }

            $this->recalculateTotals();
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
        // Si se quita un artículo, resetear regalos acumulados para evitar descuentos fantasma
        $this->discount_for_gift_products = 0;
        $this->give_away = false;
        $this->gift_products = 0;
        $this->appliedPromotions = [];
        $this->recalculateTotals();
        $this->dispatchBrowserEvent('success', 'Producto eliminado');
    }
  
    public function decreaseQuantity($productId) { // Quitar x cantidad de x articulo
        try {
            $item = Cart::get($productId);
            $product = Product::find($productId);
            if (!$item || !$product) {
                return;
            }
            Cart::remove($productId);

            $newQuantity = ((int) $item->quantity) - 1;

            if($newQuantity > 0) {
                Cart::add($item->id, $item->name, $item->price, $newQuantity, array(
                    'image' => $product->image,
                    'barcode' => $product->barcode
                ));
            } else {
                $this->discount_for_gift_products = 0;
                $this->give_away = false;
                $this->gift_products = 0;
                $this->appliedPromotions = [];
            }

            $this->recalculateTotals();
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
        $this->appliedPromotions = [];
        $this->itemsQuantity = 0;

        $this->dispatchBrowserEvent('success', 'Carrito vacio');
    }

     public function saveSale() { // Registrar compra
        $this->recalculateTotals();

        $pct = is_numeric($this->discount_for_purchase_quantity) ? (float) $this->discount_for_purchase_quantity : 0;
        if ($pct < 0 || $pct > $this->max_discount_percent) {
            $this->dispatchBrowserEvent('warning', 'El porcentaje máximo de descuento por venta es: '.$this->max_discount_percent.'%');
            return;
        }

        $payableTotal = max(0, round($this->total - $this->total_discount, 2));

        if($this->total <= 0) {
            $this->dispatchBrowserEvent('warning', 'Agrega productos a la venta');
            return;
        }

        if($this->efectivo <= 0) {
            $this->dispatchBrowserEvent('warning', 'Ingrese el efectivo');
            return;
        }
        
        if($payableTotal > (float) $this->efectivo) {
            $this->dispatchBrowserEvent('warning', 'El efectivo debe ser mayor o igual al total a pagar ($' . number_format($payableTotal, 2) . ')');
            return;
        }

        $this->change = round((float) $this->efectivo - $payableTotal, 2);

        DB::beginTransaction();
     
        try {
            $items = Cart::getContent();

            // Re-validar stock acumulado (incluyendo Paquete + Pieza en el mismo carrito)
            $lockedProducts = [];
            $piecesDemand = [];
            foreach ($items as $item) {
                $product = Product::with(['piece', 'package'])->lockForUpdate()->find($item->id);
                if (!$product) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('error', 'Producto #' . $item->id . ' no encontrado');
                    return;
                }
                $lockedProducts[$item->id] = $product;
                $qty = (int) $item->quantity;

                if ($product->type == 'Paquete') {
                    if (!$product->pieces_per_package || $product->pieces_per_package <= 0) {
                        DB::rollBack();
                        $this->dispatchBrowserEvent('error', 'El paquete ' . $product->name . ' no tiene piezas por paquete válidas');
                        return;
                    }
                    $rootId = $product->piece_id ?: $product->id;
                    $piecesDemand[$rootId] = ($piecesDemand[$rootId] ?? 0) + ($qty * (int) $product->pieces_per_package);
                } else {
                    $piecesDemand[$product->id] = ($piecesDemand[$product->id] ?? 0) + $qty;
                }
            }

            foreach ($piecesDemand as $rootId => $needed) {
                $rootProd = $lockedProducts[$rootId] ?? Product::lockForUpdate()->find($rootId);
                if ($rootProd && $rootProd->stock < $needed) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('warning', 'Stock insuficiente para ' . $rootProd->name . ' (disponible: ' . $rootProd->stock . ')');
                    return;
                }
            }

            $sale = Sale::create([
                'total_before_discounts' => Cart::getTotal(),
                'total' => $payableTotal,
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
                foreach($items as $item) {
                    SaleDetail::create([
                        'price' => $item->price,
                        'quantity' => $item->quantity,
                        'product_id' => $item->id,
                        'sale_id' => $sale->id,
                    ]);

                    $product = Product::with(['piece', 'package'])->lockForUpdate()->find($item->id);
                    $qty = (int) $item->quantity;

                    if($product->type == 'Paquete') {
                        $stock = max(0, (int) $product->stock - ($qty * (int) $product->pieces_per_package));
                        $total_package = (int) floor($stock / (int) $product->pieces_per_package);

                        $product->total_package = $total_package; 
                        $product->stock = $stock;   
                        
                        if ($product->piece) {
                            $piece = Product::lockForUpdate()->find($product->piece_id);
                            if ($piece) {
                                $piece->total_package = $total_package;
                                $piece->stock = $stock;
                                $piece->save();
                            }
                        }
                    } else {
                        $stock = max(0, (int) $product->stock - $qty);
                        $product->stock = $stock;

                        if($product->package && $product->package->pieces_per_package > 0) {
                            $package = (int) floor($stock / (int) $product->package->pieces_per_package);
                            $product->total_package = $package; 

                            $pkg = Product::lockForUpdate()->find($product->package->id);
                            if ($pkg) {
                                $pkg->total_package = $package;
                                $pkg->stock = $stock;
                                $pkg->save();
                            }
                        }
                    }

                    $product->save();
                }
            }

            DB::commit();
            Cart::clear();
            $this->print($sale->id);
            $this->efectivo = 0;
            $this->change = 0;
            $this->total = 0;
            $this->discount_for_gift_products = 0;
            $this->total_discount = 0;
            $this->discount_for_purchase_quantity = 0;
            $this->give_away = false;
            $this->gift_products = 0;
            $this->appliedPromotions = [];
            $this->itemsQuantity = 0;
            $this->client = null;
            $this->phone = null;
            $this->name = null;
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
            if (in_array($promotionDetailId, $this->appliedPromotions)) {
                return $this->dispatchBrowserEvent('warning', 'La promoción ya fue aplicada');
            }

            $promotionDetail = PromotionDetail::with(['promotion', 'promotionProducts.product', 'product'])->where('id', $promotionDetailId)->first();
            $items = Cart::get($productId);

            if (!$promotionDetail || !$items || !$promotionDetail->total_items || $promotionDetail->total_items <= 0) {
                return $this->dispatchBrowserEvent('warning', 'La promoción no aplica en esta compra');
            }

            $times = (int) floor($items['quantity'] / $promotionDetail->total_items);
            if ($times <= 0) {
                return $this->dispatchBrowserEvent('warning', 'La promoción no aplica en esta compra');
            }

            // Validar stock de todos los regalos antes de modificar el carrito
            foreach ($promotionDetail->promotionProducts as $giftProduct) {
                if (!$giftProduct->product) {
                    continue;
                }
                $giftItem = Cart::get($giftProduct->product_id);
                $needed = ($giftItem ? (int) $giftItem['quantity'] : 0) + $times;
                $available = $giftProduct->product->type == 'Paquete'
                    ? (int) $giftProduct->product->total_package
                    : (int) $giftProduct->product->stock;
                if ($available < $needed) {
                    return $this->dispatchBrowserEvent('warning', 'Stock insuficiente para el producto de regalo: ' . $giftProduct->product->name);
                }
            }

            foreach ($promotionDetail->promotionProducts as $giftProduct) {
                if (!$giftProduct->product) {
                    continue;
                }
                Cart::add($giftProduct->product->id, $giftProduct->product->name, $giftProduct->product->price, $times, array(
                    'image' => $giftProduct->product->image,
                    'barcode' => $giftProduct->product->barcode,
                ));

                $this->give_away = true;
                $this->discount_for_gift_products += ((float) $giftProduct->product->price * $times);
                $this->gift_products += $times;
            }

            $this->appliedPromotions[] = $promotionDetailId;
            $this->recalculateTotals();
            $this->dispatchBrowserEvent('success', 'Se aplicó la promoción');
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
            if (in_array($promotionDetailId, $this->appliedPromotions)) {
                return $this->dispatchBrowserEvent('warning', 'La promoción ya fue aplicada');
            }

            $promotionDetail = PromotionDetail::with(['promotion', 'promotionProducts.product', 'product'])->where('id', $promotionDetailId)->first();
            $qualifyingTotal = max(0, (float) Cart::getTotal() - (float) $this->discount_for_gift_products);

            if (!$promotionDetail || $qualifyingTotal < (float) $promotionDetail->amount) {
                return $this->dispatchBrowserEvent('warning', 'La promoción no aplica en esta compra');
            }

            // Validar stock antes de agregar regalos
            foreach ($promotionDetail->promotionProducts as $giftProduct) {
                if (!$giftProduct->product) {
                    continue;
                }
                $giftItem = Cart::get($giftProduct->product_id);
                $needed = ($giftItem ? (int) $giftItem['quantity'] : 0) + 1;
                $available = $giftProduct->product->type == 'Paquete'
                    ? (int) $giftProduct->product->total_package
                    : (int) $giftProduct->product->stock;
                if ($available < $needed) {
                    return $this->dispatchBrowserEvent('warning', 'Stock insuficiente para el producto de regalo: ' . $giftProduct->product->name);
                }
            }

            foreach ($promotionDetail->promotionProducts as $giftProduct) {
                if (!$giftProduct->product) {
                    continue;
                }
                Cart::add($giftProduct->product->id, $giftProduct->product->name, $giftProduct->product->price, 1, array(
                    'image' => $giftProduct->product->image,
                    'barcode' => $giftProduct->product->barcode,
                ));

                $this->give_away = true;
                $this->discount_for_gift_products += (float) $giftProduct->product->price;
                $this->gift_products += 1;
            }

            $this->appliedPromotions[] = $promotionDetailId;
            $this->recalculateTotals();
            $this->dispatchBrowserEvent('success', 'Se aplicó la promoción');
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
