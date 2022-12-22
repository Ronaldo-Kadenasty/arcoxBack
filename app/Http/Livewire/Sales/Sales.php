<?php

namespace App\Http\Livewire\Sales;

use App\Models\Denomination;
use App\Models\Product;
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
    public $total, $itemsQuantity, $efectivo, $change, $name;
    
    protected $paginationTheme = 'bootstrap';

    public function mount() {
        $this->clearCart();
        $this->efectivo = 0;
        $this->change = 0;    
        $this->total = 0;
        $this->itemsQuantity = 0;  
        $this->client = null;  
        $this->phone = null;  
        $this->name = null;
    }

    public function getClient() {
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
    }

    public function render()
    {
        $cart = Cart::getContent()->sortBy('name');
        $products = Product::get();
        $promotions = PromotionDetail::with(['product', 'giftProduct', 'promotion'])->where('status', true)->get();
        return view('livewire.sales.sales', compact('cart', 'products', 'promotions'));
    }

    public function ACash($value) {
        $this->efectivo = $value;
        $this->change = $this->efectivo - $this->total;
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

    public function ScanCode($code, $type, $cant = 1) {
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
                'barcode' => $product->barcode
            ));


            $this->total = Cart::getTotal();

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

    public function increaseQuantity($productId, $cant = 1) {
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
            'barcode' => $product->barcode
        ));
    
        $this->total = Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();

        $this->dispatchBrowserEvent('success', $title);
    }

    public function updateQuantity($productId, $cant = 1) {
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
                'barcode' => $product->barcode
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
  
    public function decreaseQuantity($productId) {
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

        $this->total = Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();
        $this->dispatchBrowserEvent('success', 'Producto eliminado');
    }

    public function clearCart() {
        Cart::clear();
        $this->efectivo = 0;
        $this->change = 0;
        $this->total = 0;
        $this->itemsQuantity = 0;

        $this->dispatchBrowserEvent('success', 'Carrito vacio');
    }

     public function saveSale() {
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
                'total' => $this->total,
                'items' => Cart::getTotalQuantity(),
                'cash' => $this->efectivo,
                'change' => $this->change,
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
            $this->efectivo = 0;
            $this->change = 0;
            $this->total = Cart::getTotal();
            $this->itemsQuantity = Cart::getTotalQuantity();
            $this->client = null;
            $this->phone = null;
            $this->dispatchBrowserEvent('success', 'Venta registrada con exito');
            // $this->dispatchBrowserEvent('print-ticket', ['saleId' => $sale->id]);
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al guardar la venta",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "saveSale",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al guardar la venta");   
        }
    }


    public function print($sale_id) {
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

            if($this->name != null) { // Cliente
                $printer->setJustification(Printer::JUSTIFY_LEFT);
                $printer->text("Cliente: " . $this->name . "\n\n");
            }

            foreach ($saleDetails as $product) {   // Productos 
                $total = $product->quantity * $product->price;

                $printer->setJustification(Printer::JUSTIFY_LEFT);
                $printer->text($product->quantity . " x " . $product->price . " " . $product->product->name . "\n");

                $printer->setJustification(Printer::JUSTIFY_RIGHT);
                $printer->text(' $' . $total . "\n");
            }

            $printer->text("\n");
            $printer->setJustification(Printer::JUSTIFY_RIGHT);
            $printer->text('Total a pagar: $' . $sale->total . "\n");
            $printer->text('Efectivo: $' . $this->efectivo . "\n");
            $printer->text('Cambio: $' . $this->change . "\n\n\n\n");
         
            $printer->cut();
            $printer->close();
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al imprimir el ticket",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "print",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al imprimir el ticket");  
        }
    }


    public function addPromotion($promotionDetailId) {
        $promotion = PromotionDetail::with(['promotion', 'product', 'giftProduct'])->where('id', $promotionDetailId)->first();

        if($promotion->promotion->name == 'Producto regalado') {
            Cart::add($promotion->giftProduct->id, $promotion->giftProduct->name, 0, 1, array(
                'image' => $promotion->giftProduct->image,
                'barcode' => $promotion->giftProduct->barcode
            ));
        } 

        if($promotion->promotion->name == '3 X 2') {

        }


        dd($promotion->giftProduct->id);
    }

}
