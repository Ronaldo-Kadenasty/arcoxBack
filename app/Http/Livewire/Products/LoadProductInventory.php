<?php

namespace App\Http\Livewire\Products;

use App\Models\CargoDetail;
use App\Models\Product;
use App\Models\Providers;
use Livewire\Component;
use Darryldecode\Cart\Facades\CartFacade as Cart;
use Illuminate\Support\Facades\Auth;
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

    public $total = 0;
    public $itemsQuantity = 0;
    public $bills = 0;
    public $provider_id = '';
    public $productSearch = '';
    public $scanQuantity = 1;

    protected function cart()
    {
        return Cart::session('load_inv_user_' . (Auth::id() ?? 'guest'));
    }

    public function mount()
    {
        $this->resetLoadState(true);
    }

    protected function resetLoadState(bool $resetForm = false)
    {
        $this->cart()->clear();
        $this->total = 0;
        $this->itemsQuantity = 0;
        $this->productSearch = '';
        $this->scanQuantity = 1;

        if ($resetForm) {
            $this->bills = 0;
            $this->provider_id = '';
        }
    }

    protected function recalculateCartTotals()
    {
        $this->total = (float) $this->cart()->getTotal();
        $this->itemsQuantity = (int) $this->cart()->getTotalQuantity();
    }

    public function clearProductSearch()
    {
        $this->productSearch = '';
    }

    public function render()
    {
        $providers = Providers::orderBy('name')->get();
        $cart = $this->cart()->getContent()->sortBy('name');

        $missingCostCount = $cart->filter(fn ($item) => (float) $item->price <= 0)->count();
        $freightValue = is_numeric($this->bills) && (float) $this->bills > 0 ? (float) $this->bills : 0.0;
        $grandTotal = round($this->total + $freightValue, 2);

        // Búsqueda activa bajo demanda (máx. 10 resultados)
        $searchResults = collect();
        $term = trim((string) $this->productSearch);

        if ($term !== '') {
            $like = '%' . $term . '%';
            $startsWith = $term . '%';

            $matches = Product::with('category')
                ->where(function ($q) use ($like) {
                    $q->where('name', 'like', $like)
                        ->orWhere('barcode', 'like', $like)
                        ->orWhereHas('category', function ($cq) use ($like) {
                            $cq->where('name', 'like', $like);
                        });
                })
                ->orderByRaw(
                    'CASE WHEN barcode = ? THEN 0 WHEN name LIKE ? THEN 1 ELSE 2 END, name ASC',
                    [$term, $startsWith]
                )
                ->limit(10)
                ->get();

            $searchResults = $matches->map(function (Product $product) {
                $currentStock = $product->type == 'Paquete' ? (int) $product->total_package : (int) $product->stock;
                $inCart = $this->cart()->get($product->id);

                return [
                    'id' => (int) $product->id,
                    'name' => $product->name,
                    'barcode' => $product->barcode,
                    'last_price' => (float) $product->last_price,
                    'price' => (float) $product->price,
                    'image' => $product->image,
                    'type' => $product->type,
                    'pieces_per_package' => (int) $product->pieces_per_package,
                    'category' => $product->category ? $product->category->name : null,
                    'current_stock' => $currentStock,
                    'in_cart_qty' => $inCart ? (int) $inCart->quantity : 0,
                ];
            });
        }

        return view('livewire.products.load-product-inventory', compact(
            'cart',
            'providers',
            'searchResults',
            'missingCostCount',
            'freightValue',
            'grandTotal'
        ));
    }

    protected function buildAttributes(Product $product): array
    {
        return [
            'image' => $product->image,
            'barcode' => $product->barcode,
            'type' => $product->type,
            'pieces_per_package' => (int) $product->pieces_per_package,
            'last_price' => (float) $product->last_price,
            'current_stock' => $product->type == 'Paquete' ? (int) $product->total_package : (int) $product->stock,
            'profit_percentage' => (float) $product->profit_percentage,
        ];
    }

    protected function addProductToLoad(Product $product, int $cant)
    {
        $cant = max(1, $cant);

        if ($this->InCart($product->id)) {
            $cartItem = $this->cart()->get($product->id);
            $this->increaseQuantity($product->id, $cartItem->price, $cant);
            return;
        }

        // Entra con costo 0 para obligar a capturar el costo real de factura (last_price va como placeholder)
        $this->cart()->add($product->id, $product->name, 0, $cant, $this->buildAttributes($product));

        $this->recalculateCartTotals();
        $this->dispatchBrowserEvent('success', 'Producto agregado');
    }

    public function selectProduct($productId, $cant = null)
    {
        $qty = $cant !== null ? max(1, (int) $cant) : max(1, (int) $this->scanQuantity);
        $product = Product::find($productId);

        if (!$product) {
            $this->dispatchBrowserEvent('warning', 'El producto no está registrado, regístrelo primero');
            return;
        }

        $this->addProductToLoad($product, $qty);
        $this->productSearch = '';
        $this->scanQuantity = 1;
        $this->dispatchBrowserEvent('focusInvSearch');
    }

    public function ScanCode($code, $type = 'code', $cant = null)
    {
        $this->dispatchBrowserEvent('resetCodeLoadProductInventory');
        $code = trim((string) $code);
        if ($code === '') {
            return;
        }

        $qty = $cant !== null ? max(1, (int) $cant) : max(1, (int) $this->scanQuantity);
        $product = $type == 'code'
            ? Product::where('barcode', $code)->first()
            : Product::where('name', $code)->first();

        if (!$product) {
            $this->dispatchBrowserEvent('warning', 'El producto no está registrado, regístrelo primero');
            return;
        }

        $this->addProductToLoad($product, $qty);
        $this->scanQuantity = 1;
    }

    public function InCart($productId)
    {
        return (bool) $this->cart()->get($productId);
    }

    public function increaseQuantity($productId, $price = null, $cant = 1)
    {
        $product = Product::find($productId);
        if (!$product) {
            $this->dispatchBrowserEvent('error', 'Producto no encontrado');
            return;
        }

        $exist = $this->cart()->get($productId);
        $title = $exist ? 'Cantidad actualizada' : 'Producto agregado';
        $unitPrice = $price !== null ? (float) $price : ($exist ? (float) $exist->price : 0.0);

        $this->cart()->add($product->id, $product->name, $unitPrice, max(1, (int) $cant), $this->buildAttributes($product));

        $this->recalculateCartTotals();
        $this->dispatchBrowserEvent('success', $title);
    }

    public function updatePrice($productId, $cost)
    {
        $product = Product::find($productId);
        $exist = $this->cart()->get($productId);

        if (!$product || !$exist) {
            return;
        }

        if ($cost === '' || $cost === null) {
            $this->cart()->update($product->id, ['price' => 0]);
            $this->recalculateCartTotals();
            return;
        }

        if (!is_numeric($cost) || (float) $cost < 0) {
            $this->dispatchBrowserEvent('warning', 'Ingresa un costo numérico válido (mayor o igual a 0)');
            $this->dispatchBrowserEvent('syncInvCostInput', [
                'id' => (int) $productId,
                'cost' => (float) $exist->price > 0 ? (float) $exist->price : '',
            ]);
            return;
        }

        $this->cart()->update($product->id, [
            'price' => round((float) $cost, 2),
        ]);

        $this->recalculateCartTotals();
        $this->dispatchBrowserEvent('success', 'Costo actualizado');
    }

    public function updateQuantity($productId, $price = null, $cant = 1)
    {
        $product = Product::find($productId);
        if (!$product) {
            return;
        }

        $exist = $this->cart()->get($productId);
        $title = $exist ? 'Cantidad actualizada' : 'Producto agregado';
        $unitPrice = $price !== null ? (float) $price : ($exist ? (float) $exist->price : 0.0);
        $qty = (int) $cant;

        $this->cart()->remove($productId);

        if ($qty > 0) {
            $this->cart()->add($product->id, $product->name, $unitPrice, $qty, $this->buildAttributes($product));
            $this->recalculateCartTotals();
            $this->dispatchBrowserEvent('success', $title);
        } else {
            $this->recalculateCartTotals();
            $this->dispatchBrowserEvent('success', 'Producto eliminado');
        }
    }

    public function removeItem($productId)
    {
        $this->cart()->remove($productId);
        $this->recalculateCartTotals();
        $this->dispatchBrowserEvent('success', 'Producto eliminado');
    }

    public function decreaseQuantity($productId, $price = null)
    {
        $item = $this->cart()->get($productId);
        $product = Product::find($productId);

        if (!$item || !$product) {
            return;
        }

        $unitPrice = $price !== null ? (float) $price : (float) $item->price;
        $this->cart()->remove($productId);

        $newQuantity = ((int) $item->quantity) - 1;

        if ($newQuantity > 0) {
            $this->cart()->add($item->id, $item->name, $unitPrice, $newQuantity, $this->buildAttributes($product));
            $this->recalculateCartTotals();
            $this->dispatchBrowserEvent('success', 'Cantidad actualizada');
        } else {
            $this->recalculateCartTotals();
            $this->dispatchBrowserEvent('success', 'Producto eliminado');
        }
    }

    public function clearCart()
    {
        $this->resetLoadState(false);
        $this->dispatchBrowserEvent('success', 'Carga cancelada');
    }

    public function loadInventory()
    {
        $this->validate([
            'provider_id' => 'required|exists:providers,id',
            'bills' => 'required|numeric|min:0',
        ]);

        $items = $this->cart()->getContent();
        $this->recalculateCartTotals();

        if ($items->isEmpty() || $this->total <= 0) {
            $this->dispatchBrowserEvent('warning', 'Agrega productos con costo mayor a $0 para cargar');
            return;
        }

        foreach ($items as $item) {
            if ((float) $item->price <= 0) {
                $this->dispatchBrowserEvent('warning', 'Ingresa un costo mayor a $0 para: ' . $item->name);
                return;
            }
        }

        DB::beginTransaction();

        try {
            $freightTotal = (float) $this->bills;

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
                $costo_de_flete = ($freightTotal * $porcentage_de_flete) / 100;
                $costo_neto_pieza = ($precio_total_producto + $costo_de_flete) / $piezas_totales;
                $precio_calculado = (($costo_neto_pieza * (float) $product->profit_percentage) / 100) + $costo_neto_pieza;

                $newStock = (int) $product->stock + $piezas_totales;
                $product->stock = $newStock;
                $product->provider_id = $this->provider_id;
                $product->last_price = $unitPrice;

                if ($product->type == 'Paquete') {
                    $piecesPerPkg = (int) $product->pieces_per_package;
                    $product->net_cost = round($costo_neto_pieza * $piecesPerPkg, 2);
                    $precio_paquete = $precio_calculado * $piecesPerPkg;

                    if ((float) $product->price < $precio_paquete) {
                        $product->price = ceil($precio_paquete);
                    }

                    $newTotalPackage = (int) floor($newStock / $piecesPerPkg);
                    $product->total_package = $newTotalPackage;

                    if ($product->piece) {
                        $piece = Product::lockForUpdate()->find($product->piece_id);
                        if ($piece) {
                            $pieceProfit = (float) ($piece->profit_percentage ?: $product->profit_percentage);
                            $pieceCalcPrice = (($costo_neto_pieza * $pieceProfit) / 100) + $costo_neto_pieza;
                            $piece->net_cost = round($costo_neto_pieza, 2);
                            if ((float) $piece->price < $pieceCalcPrice) {
                                $piece->price = ceil($pieceCalcPrice);
                            }
                            $piece->stock = $newStock;
                            $piece->total_package = $newTotalPackage;
                            $piece->provider_id = $this->provider_id;
                            $piece->last_price = round($unitPrice / $piecesPerPkg, 2);
                            $piece->save();
                        }
                    }
                } else {
                    $product->net_cost = round($costo_neto_pieza, 2);
                    if ((float) $product->price < $precio_calculado) {
                        $product->price = ceil($precio_calculado);
                    }

                    // Pieza con paquete vinculado: sincronizar stock, total_package, costo neto, precio y proveedor
                    if ($product->package && $product->package->pieces_per_package > 0) {
                        $piecesPerPkg = (int) $product->package->pieces_per_package;
                        $total_package = (int) floor($newStock / $piecesPerPkg);
                        $product->total_package = $total_package;

                        $pkg = Product::lockForUpdate()->find($product->package->id);
                        if ($pkg) {
                            $pkgNetCost = round($costo_neto_pieza * $piecesPerPkg, 2);
                            $pkgProfit = (float) ($pkg->profit_percentage ?: $product->profit_percentage);
                            $pkgCalcPrice = (($pkgNetCost * $pkgProfit) / 100) + $pkgNetCost;

                            $pkg->stock = $newStock;
                            $pkg->total_package = $total_package;
                            $pkg->net_cost = $pkgNetCost;
                            $pkg->provider_id = $this->provider_id;
                            $pkg->last_price = round($unitPrice * $piecesPerPkg, 2);
                            if ((float) $pkg->price < $pkgCalcPrice) {
                                $pkg->price = ceil($pkgCalcPrice);
                            }
                            $pkg->save();
                        }
                    }
                }

                $product->save();

                CargoDetail::create([
                    'total_expense' => $freightTotal,
                    'partial_expense' => round($costo_de_flete, 2),
                    'expense_percentage' => round($porcentage_de_flete, 2),
                    'total' => round($qty * (float) $product->net_cost, 2),
                    'items' => $qty,
                    'product_id' => $product->id,
                    'udv_id' => null,
                    'provider_id' => $this->provider_id,
                ]);
            }

            DB::commit();

            $this->resetLoadState(true);
            $this->dispatchBrowserEvent('success', 'Carga al almacén registrada con éxito');
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al cargar inventario al almacén",
                'component' => 'app\Http\Livewire\Products\LoadProductInventory.php',
                'function' => "loadInventory",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al cargar inventario al almacén");
        }
    }
}
