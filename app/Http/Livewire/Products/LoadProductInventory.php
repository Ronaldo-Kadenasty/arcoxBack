<?php

namespace App\Http\Livewire\Products;

use App\Models\CargoDetail;
use App\Models\Product;
use App\Models\Providers;
use Livewire\Component;
use Darryldecode\Cart\Facades\CartFacade as Cart;
use Illuminate\Support\Facades\DB;
use Throwable;


class LoadProductInventory extends Component
{
    protected $listeners = ['updateComponent' => '$refresh'];

    protected $messages = [
        'provider_id.required' => 'El proveedor es requerido.',
        'provider_id.exists' => 'El proveedor seleccionado no existe.',
        'bills.required' => 'El costo del flete es requerido.',
        'bills.numeric' => 'El costo del flete debe ser numérico.',
        'bills.min' => 'El costo del flete no puede ser negativo.',
    ];

    public $total, $itemsQuantity, $bills, $provider_id;

    public function mount()
    {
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

    public function ScanCode($code, $type, $cant = 1)
    {
        $this->dispatchBrowserEvent('resetCodeLoadProductInventory');
        $product = null;
        if ($type == 'code') {
            $product = Product::where('barcode', $code)->first();
        } else {
            $product = Product::where('name', $code)->first();
        }

        if ($product == null || empty($product)) {
            $this->dispatchBrowserEvent('warning', 'El producto no esta registrado, registrelo');
        } else {
            if ($this->InCart($product->id)) {
                $cart = Cart::get($product->id);
                $this->increaseQuantity($product->id, $cart->price, $cant);
                return;
            }

            Cart::add($product->id, $product->name, 0, max(1, (int) $cant), array(
                'image' => $product->image,
            ));

            $this->total = Cart::getTotal();
            $this->itemsQuantity = Cart::getTotalQuantity();

            $this->dispatchBrowserEvent('success', 'Producto agregado');
        }
    }

    public function InCart($productId)
    {
        $exist = Cart::get($productId);

        if ($exist) {
            return true;
        } else {
            return false;
        }
    }

    public function increaseQuantity($productId, $price, $cant = 1)
    {
        $product = Product::find($productId);
        if (!$product) {
            $this->dispatchBrowserEvent('error', 'Producto no encontrado');
            return;
        }

        $exist = Cart::get($productId);
        $title = $exist ? 'Cantidad actualizada' : 'Producto agregado';

        Cart::add($product->id, $product->name, (float) $price, max(1, (int) $cant), array(
            'image' => $product->image,
        ));

        $this->total = Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();

        $this->dispatchBrowserEvent('success', $title);
    }

    public function updatePrice($productId, $cost)
    {
        $product = Product::find($productId);
        $exist = Cart::get($productId);

        if (!$product || !$exist) {
            return;
        }

        if ($cost === '' || !is_numeric($cost) || (float) $cost < 0) {
            $this->dispatchBrowserEvent('warning', 'Ingresa un costo numérico válido (mayor o igual a 0)');
            return;
        }

        Cart::update($product->id, array(
            'price' => (float) $cost,
        ));

        $this->total = Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();

        $this->dispatchBrowserEvent('success', 'Precio actualizado');
    }

    public function updateQuantity($productId, $price, $cant = 1)
    {
        $product = Product::find($productId);
        if (!$product) {
            return;
        }

        $exist = Cart::get($productId);
        $title = $exist ? 'Cantidad actualizada' : 'Producto agregado';
        $qty = (int) $cant;

        $this->removeItem($productId);

        if ($qty > 0) {
            Cart::add($product->id, $product->name, (float) $price, $qty, array(
                'image' => $product->image,
            ));
            $this->total = Cart::getTotal();
            $this->itemsQuantity = Cart::getTotalQuantity();

            $this->dispatchBrowserEvent('success', $title);
        }
    }

    public function removeItem($productId)
    {
        Cart::remove($productId);
        $this->total = Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();
        $this->dispatchBrowserEvent('success', 'Producto eliminado');
    }

    public function decreaseQuantity($productId, $price)
    {
        $item = Cart::get($productId);
        $product = Product::find($productId);

        if (!$item || !$product) {
            return;
        }

        Cart::remove($productId);

        $newQuantity = ((int) $item->quantity) - 1;

        if ($newQuantity > 0) {
            Cart::add($item->id, $item->name, (float) $price, $newQuantity, array(
                'image' => $product->image,
            ));
        }

        $this->total = Cart::getTotal();
        $this->itemsQuantity = Cart::getTotalQuantity();
        $this->dispatchBrowserEvent('success', 'Cantidad actualizada');
    }

    public function clearCart()
    {
        Cart::clear();
        $this->total = 0;
        $this->itemsQuantity = 0;

        $this->dispatchBrowserEvent('success', 'Carrito vacio');
    }

    public function loadInventory()
    {
        $this->validate([
            'provider_id' => 'required|exists:providers,id',
            'bills' => 'required|numeric|min:0',
        ]);

        $items = Cart::getContent();
        if ($items->isEmpty() || $this->total <= 0) {
            $this->dispatchBrowserEvent('warning', 'Agrega productos con costo mayor a $0 para cargar');
            return;
        }

        // Validar que ningún producto del carrito quede con precio <= 0
        foreach ($items as $item) {
            if ((float) $item->price <= 0) {
                $this->dispatchBrowserEvent('warning', 'Ingresa un costo mayor a $0 para: ' . $item->name);
                return;
            }
        }

        DB::beginTransaction();

        try {
            foreach ($items as $item) {
                $product = Product::with(['piece', 'package'])->lockForUpdate()->find($item->id);
                if (!$product) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('error', 'Producto #' . $item->id . ' no encontrado');
                    return;
                }

                $qty = (int) $item->quantity;
                $unitPrice = (float) $item->price;

                if ($product->type == 'Paquete') {
                    if (!$product->pieces_per_package || $product->pieces_per_package <= 0) {
                        DB::rollBack();
                        $this->dispatchBrowserEvent('error', 'El paquete ' . $product->name . ' no tiene piezas por paquete válidas');
                        return;
                    }
                    $piezas_totales = (int) $product->pieces_per_package * $qty;
                } else {
                    $piezas_totales = $qty;
                }

                $precio_total_producto = $unitPrice * $qty;
                $porcentage_de_flete = ($precio_total_producto * 100) / (float) $this->total;
                $costo_de_flete = ((float) $this->bills * $porcentage_de_flete) / 100;
                $costo_neto_producto = ($precio_total_producto + $costo_de_flete) / $piezas_totales;
                $precio_calculado = (($costo_neto_producto * (float) $product->profit_percentage) / 100) + $costo_neto_producto;

                $newStock = (int) $product->stock + $piezas_totales;
                $product->stock = $newStock;
                $product->provider_id = $this->provider_id;
                $product->last_price = $unitPrice;

                if ($product->type == 'Paquete') {
                    $piecesPerPkg = (int) $product->pieces_per_package;
                    $product->net_cost = $costo_neto_producto * $piecesPerPkg;
                    $precio_paquete = $precio_calculado * $piecesPerPkg;

                    if ($product->price < $precio_paquete) {
                        $product->price = ceil($precio_paquete);
                    }

                    $newTotalPackage = (int) floor($newStock / $piecesPerPkg);
                    $product->total_package = $newTotalPackage;

                    if ($product->piece) {
                        $piece = Product::lockForUpdate()->find($product->piece_id);
                        if ($piece) {
                            $piece->net_cost = $costo_neto_producto;
                            if ($piece->price < $precio_calculado) {
                                $piece->price = ceil($precio_calculado);
                            }
                            $piece->stock = $newStock;
                            $piece->total_package = $newTotalPackage;
                            $piece->provider_id = $this->provider_id;
                            $piece->last_price = round($unitPrice / $piecesPerPkg, 2);
                            $piece->save();
                        }
                    }
                } else {
                    // Pieza suelta: NO sumar doble y usar pieces_per_package real del paquete vinculado
                    if ($product->package && $product->package->pieces_per_package > 0) {
                        $total_package = (int) floor($newStock / (int) $product->package->pieces_per_package);
                        $product->total_package = $total_package;

                        $pkg = Product::lockForUpdate()->find($product->package->id);
                        if ($pkg) {
                            $pkg->stock = $newStock;
                            $pkg->total_package = $total_package;
                            $pkg->save();
                        }
                    }

                    $product->net_cost = $costo_neto_producto;
                    if ($product->price < $precio_calculado) {
                        $product->price = ceil($precio_calculado);
                    }
                }

                $product->save();

                CargoDetail::create([
                    'total_expense' => $this->bills,
                    'partial_expense' => $costo_de_flete,
                    'expense_percentage' => $porcentage_de_flete,
                    'total' => ($qty * $product->net_cost),
                    'items' => $qty,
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
