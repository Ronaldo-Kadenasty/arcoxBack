<?php

namespace App\Http\Livewire\Sales;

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
use Mike42\Escpos\PrintConnectors\WindowsPrintConnector;
use Mike42\Escpos\Printer;

class Sales extends Component
{
    use WithPagination;

    public $search = '';
    public $productSearch = '';
    public $phone = '';
    public $client = null;
    public $name = null;

    public $discount_for_gift_products = 0;
    public $give_away = false;
    public $gift_products = 0;
    public $total = 0;
    public $itemsQuantity = 0;
    public $efectivo = 0;
    public $change = 0;
    public $discount_for_purchase_quantity = 0;
    public $max_discount_percent = 0;
    public $total_discount = 0;
    public $appliedPromotions = [];
    public $lastSaleId = null;

    protected $paginationTheme = 'bootstrap';

    protected $listeners = [
        'scan-code' => 'ScanCode',
        'removeItem',
        'clearCart',
        'saveSale',
    ];

    protected function cart()
    {
        return Cart::session('pos_user_' . (Auth::id() ?? 'guest'));
    }

    public function mount()
    {
        $dxc = Promotion::where('code', 'DxC')->first();
        $this->max_discount_percent = $dxc ? (float) $dxc->discount_percentage : 0;
        $this->resetSaleState(true);
    }

    protected function resetSaleState(bool $clearClient = false)
    {
        $this->cart()->clear();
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
        $this->productSearch = '';

        if ($clearClient) {
            $this->client = null;
            $this->phone = '';
            $this->name = null;
        }
    }

    protected function syncGiftMetricsFromAppliedPromotions()
    {
        $discount = 0.0;
        $giftsCount = 0;

        foreach ($this->appliedPromotions as $promo) {
            foreach ($promo['gifts'] ?? [] as $gift) {
                $qty = (int) ($gift['qty'] ?? 0);
                $price = (float) ($gift['price'] ?? 0);
                $giftsCount += $qty;
                $discount += ($price * $qty);
            }
        }

        $this->discount_for_gift_products = round($discount, 2);
        $this->gift_products = $giftsCount;
        $this->give_away = $giftsCount > 0;
    }

    protected function removeUnitsFromCart(int $productId, int $qtyToRemove)
    {
        if ($qtyToRemove <= 0) {
            return;
        }

        $item = $this->cart()->get($productId);
        if (!$item) {
            return;
        }

        $remaining = ((int) $item->quantity) - $qtyToRemove;
        $this->cart()->remove($productId);

        if ($remaining > 0) {
            $this->cart()->add($item->id, $item->name, $item->price, $remaining, $item->attributes->toArray());
        }
    }

    /**
     * Revalida todas las promociones aplicadas tras cualquier reducción o eliminación
     * en el carrito, retirando regalos y descuentos de promociones que ya no califican.
     */
    protected function revalidateAppliedPromotions(): bool
    {
        if (empty($this->appliedPromotions)) {
            $this->syncGiftMetricsFromAppliedPromotions();
            return false;
        }

        $revokedAny = false;
        $changed = true;

        // Iterar hasta estabilizar (retirar regalos de una promo puede afectar a otra CxP)
        while ($changed) {
            $changed = false;

            // Total de unidades regaladas por producto en las promociones todavía activas
            $giftedByProduct = [];
            $totalGiftValue = 0.0;
            foreach ($this->appliedPromotions as $promo) {
                foreach ($promo['gifts'] ?? [] as $gift) {
                    $pid = (int) $gift['product_id'];
                    $giftedByProduct[$pid] = ($giftedByProduct[$pid] ?? 0) + (int) $gift['qty'];
                    $totalGiftValue += ((float) $gift['price'] * (int) $gift['qty']);
                }
            }

            $cartTotal = (float) $this->cart()->getTotal();
            $paidSubtotal = max(0, round($cartTotal - $totalGiftValue, 2));

            foreach ($this->appliedPromotions as $index => $promo) {
                $stillValid = true;

                // 1) Todos los regalos deben seguir presentes en el carrito con al menos la cantidad regalada
                foreach ($promo['gifts'] ?? [] as $gift) {
                    $pid = (int) $gift['product_id'];
                    $cartItem = $this->cart()->get($pid);
                    $inCartQty = $cartItem ? (int) $cartItem->quantity : 0;
                    if ($inCartQty < ($giftedByProduct[$pid] ?? 0)) {
                        $stillValid = false;
                        break;
                    }
                }

                // 2) Condición propia de cada tipo de promoción
                if ($stillValid) {
                    if (($promo['code'] ?? '') === 'CPxP') {
                        $qPid = (int) ($promo['product_id'] ?? 0);
                        $requiredPaid = (int) ($promo['required_paid_qty'] ?? 0);
                        $cartItem = $this->cart()->get($qPid);
                        $inCartQty = $cartItem ? (int) $cartItem->quantity : 0;
                        $paidQty = $inCartQty - ($giftedByProduct[$qPid] ?? 0);

                        if ($requiredPaid <= 0 || $paidQty < $requiredPaid) {
                            $stillValid = false;
                        }
                    } elseif (($promo['code'] ?? '') === 'CxP') {
                        $minAmount = (float) ($promo['amount'] ?? 0);
                        if ($paidSubtotal < $minAmount) {
                            $stillValid = false;
                        }
                    }
                }

                if (!$stillValid) {
                    foreach ($promo['gifts'] ?? [] as $gift) {
                        $this->removeUnitsFromCart((int) $gift['product_id'], (int) $gift['qty']);
                    }
                    unset($this->appliedPromotions[$index]);
                    $this->appliedPromotions = array_values($this->appliedPromotions);
                    $revokedAny = true;
                    $changed = true;
                    break;
                }
            }
        }

        $this->syncGiftMetricsFromAppliedPromotions();
        return $revokedAny;
    }

    protected function recalculateTotals()
    {
        $this->syncGiftMetricsFromAppliedPromotions();

        $cartTotal = (float) $this->cart()->getTotal();
        $this->itemsQuantity = (int) $this->cart()->getTotalQuantity();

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

        if ($this->discount_for_gift_products >= $cartTotal) {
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
        } elseif ($pct > $this->max_discount_percent) {
            $pct = $this->max_discount_percent;
            $this->discount_for_purchase_quantity = $this->max_discount_percent;
        }

        $this->total_discount = $pct > 0
            ? round(($this->total * $pct) / 100, 2)
            : 0;

        $payable = max(0, round($this->total - $this->total_discount, 2));
        $cash = is_numeric($this->efectivo) ? (float) $this->efectivo : 0;
        $this->change = $cash > 0 ? round($cash - $payable, 2) : 0;
    }

    /**
     * Valida stock combinado (Pieza + Paquete del mismo producto raíz) contra BD.
     * Devuelve null si hay stock suficiente o un mensaje de error legible.
     */
    protected function validateCombinedCartStock(array $proposedQtyByProductId): ?string
    {
        $nonZero = array_filter($proposedQtyByProductId, fn ($q) => (int) $q > 0);
        if (empty($nonZero)) {
            return null;
        }

        $products = Product::with(['piece', 'package'])
            ->whereIn('id', array_keys($nonZero))
            ->get()
            ->keyBy('id');

        $piecesDemand = [];

        foreach ($nonZero as $pid => $qty) {
            $product = $products->get($pid);
            if (!$product) {
                return 'Producto #' . $pid . ' no encontrado';
            }

            $qty = (int) $qty;
            if ($product->type == 'Paquete') {
                if (!$product->pieces_per_package || $product->pieces_per_package <= 0) {
                    return 'El paquete ' . $product->name . ' no tiene piezas por paquete válidas';
                }
                if ((int) $product->total_package < $qty) {
                    return 'Stock insuficiente para ' . $product->name . ' (disponible: ' . (int) $product->total_package . ')';
                }
                $rootId = $product->piece_id ?: $product->id;
                $piecesDemand[$rootId] = ($piecesDemand[$rootId] ?? 0) + ($qty * (int) $product->pieces_per_package);
            } else {
                if ((int) $product->stock < $qty) {
                    return 'Stock insuficiente para ' . $product->name . ' (disponible: ' . (int) $product->stock . ')';
                }
                $piecesDemand[$product->id] = ($piecesDemand[$product->id] ?? 0) + $qty;
            }
        }

        $missingRootIds = array_diff(array_keys($piecesDemand), $products->keys()->all());
        $extraRoots = !empty($missingRootIds)
            ? Product::whereIn('id', $missingRootIds)->get()->keyBy('id')
            : collect();

        foreach ($piecesDemand as $rootId => $neededPieces) {
            $root = $products->get($rootId) ?? $extraRoots->get($rootId);
            if ($root && (int) $root->stock < $neededPieces) {
                return 'Stock combinado insuficiente para ' . $root->name . ' (disponible: ' . (int) $root->stock . ' pzas, solicitado: ' . $neededPieces . ' pzas)';
            }
        }

        return null;
    }

    protected function getCurrentCartQuantities(): array
    {
        $map = [];
        foreach ($this->cart()->getContent() as $item) {
            $map[(int) $item->id] = (int) $item->quantity;
        }
        return $map;
    }

    public function updatedEfectivo($value)
    {
        $this->ACash($value);
    }

    public function updatedDiscountForPurchaseQuantity($value)
    {
        $this->disocuntForPurchaseQuantity($value);
    }

    public function getClient()
    {
        try {
            $phone = trim((string) $this->phone);
            if ($phone === '') {
                $this->clearClient();
                $this->dispatchBrowserEvent('warning', 'Ingresa un teléfono para buscar al cliente');
                return;
            }

            $found = User::with(['roles'])->whereHas('roles', function ($query) {
                $query->where('name', 'Client');
            })->where('phone', $phone)->first();

            if ($found === null) {
                $this->client = null;
                $this->name = null;
                $this->dispatchBrowserEvent('warning', 'Cliente no encontrado');
            } else {
                $this->client = $found;
                $this->name = $found->name;
                $this->phone = $found->phone;
                $this->dispatchBrowserEvent('success', 'Cliente asignado: ' . $found->name);
            }
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al obtener al cliente');
            activity()->withProperties([
                'key' => "Error al obtener al cliente",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "getClient",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al obtener al cliente");
        }
    }

    public function clearClient()
    {
        $this->client = null;
        $this->phone = '';
        $this->name = null;
    }

    public function clearProductSearch()
    {
        $this->productSearch = '';
    }

    public function render()
    {
        $cart = $this->cart()->getContent()->sortBy('name');

        $promotions = PromotionDetail::with(['product', 'promotionProducts.product', 'promotion'])
            ->whereHas('promotion', function ($query) {
                return $query->where('code', '!=', 'PxQR');
            })
            ->where('status', true)
            ->get()
            ->filter(function ($detail) {
                if (!$detail->promotion) {
                    return false;
                }
                if ($detail->promotion->code === 'CPxP' && !$detail->product) {
                    return false;
                }
                return $detail->promotionProducts->contains(fn ($pp) => $pp->product !== null);
            });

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
                $available = $product->type == 'Paquete' ? (int) $product->total_package : (int) $product->stock;
                $inCart = $this->cart()->get($product->id);

                return [
                    'id' => (int) $product->id,
                    'name' => $product->name,
                    'barcode' => $product->barcode,
                    'price' => (float) $product->price,
                    'image' => $product->image,
                    'type' => $product->type,
                    'pieces_per_package' => (int) $product->pieces_per_package,
                    'category' => $product->category ? $product->category->name : null,
                    'available' => $available,
                    'in_cart_qty' => $inCart ? (int) $inCart->quantity : 0,
                ];
            });
        }

        $appliedPromotionIds = array_column($this->appliedPromotions, 'id');

        return view('livewire.sales.sales', compact('cart', 'promotions', 'searchResults', 'appliedPromotionIds'));
    }

    public function ACash($value)
    {
        try {
            if ($value === '' || $value === null) {
                $this->efectivo = 0;
            } elseif (is_numeric($value)) {
                $this->efectivo = max(0, (float) $value);
            } else {
                $this->efectivo = 0;
            }
            $this->recalculateTotals();
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al calcular el cambio vuelva a intentarlo');
        }
    }

    public function disocuntForPurchaseQuantity($value)
    {
        try {
            $pct = ($value === '' || $value === null || !is_numeric($value)) ? 0 : (float) $value;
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
            $this->recalculateTotals();
        } catch (Throwable $th) {
            $this->efectivo = 0;
            $this->change = 0;
            $this->total_discount = 0;
        }
    }

    public function resetAmount()
    {
        $this->change = 0;
        $this->efectivo = 0;
    }

    public function selectProduct($productId, $cant = 1)
    {
        $product = Product::find($productId);
        if (!$product) {
            $this->dispatchBrowserEvent('warning', 'El producto no está registrado');
            return;
        }

        $added = $this->addProductToCart($product, max(1, (int) $cant));
        if ($added) {
            $this->productSearch = '';
            $this->dispatchBrowserEvent('focusPosSearch');
        }
    }

    protected function addProductToCart(Product $product, int $cant): bool
    {
        $cant = max(1, $cant);

        if ($this->InCart($product->id)) {
            return $this->increaseQuantity($product->id, $cant);
        }

        $proposed = $this->getCurrentCartQuantities();
        $proposed[$product->id] = $cant;
        $stockError = $this->validateCombinedCartStock($proposed);

        if ($stockError !== null) {
            $this->dispatchBrowserEvent('warning', $stockError);
            return false;
        }

        $this->cart()->add($product->id, $product->name, $product->price, $cant, [
            'image' => $product->image,
            'barcode' => $product->barcode,
            'type' => $product->type,
            'pieces_per_package' => (int) $product->pieces_per_package,
        ]);

        $this->recalculateTotals();
        $this->dispatchBrowserEvent('success', 'Producto agregado');
        return true;
    }

    public function ScanCode($code, $type = 'code', $cant = 1)
    {
        $this->dispatchBrowserEvent('resetBarcodeInput');
        $code = trim((string) $code);
        if ($code === '') {
            return;
        }

        $product = $type == 'code'
            ? Product::where('barcode', $code)->first()
            : Product::where('name', $code)->first();

        $cant = max(1, (int) ($cant ?: 1));

        if (!$product) {
            $this->dispatchBrowserEvent('warning', 'El producto no está registrado');
            return;
        }

        $this->addProductToCart($product, $cant);
    }

    public function InCart($productId)
    {
        return (bool) $this->cart()->get($productId);
    }

    public function increaseQuantity($productId, $cant = 1)
    {
        try {
            $cant = max(1, (int) $cant);
            $product = Product::find($productId);
            if (!$product) {
                $this->dispatchBrowserEvent('error', 'Producto no encontrado');
                return false;
            }

            $exist = $this->cart()->get($productId);
            $title = $exist ? 'Cantidad actualizada' : 'Producto agregado';
            $newQty = $cant + ($exist ? (int) $exist->quantity : 0);

            $proposed = $this->getCurrentCartQuantities();
            $proposed[$product->id] = $newQty;
            $stockError = $this->validateCombinedCartStock($proposed);

            if ($stockError !== null) {
                $this->dispatchBrowserEvent('warning', $stockError);
                return false;
            }

            $this->cart()->add($product->id, $product->name, $product->price, $cant, [
                'image' => $product->image,
                'barcode' => $product->barcode,
                'type' => $product->type,
                'pieces_per_package' => (int) $product->pieces_per_package,
            ]);

            $this->recalculateTotals();
            $this->dispatchBrowserEvent('success', $title);
            return true;
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al modificar la cantidad del producto');
            activity()->withProperties([
                'key' => "Error al modificar la cant del producto",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "increaseQuantity",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al modificar la cant del producto");
            return false;
        }
    }

    public function updateQuantity($productId, $cant = 1)
    {
        try {
            $cant = (int) $cant;
            $product = Product::find($productId);
            if (!$product) {
                $this->dispatchBrowserEvent('error', 'Producto no encontrado');
                return;
            }

            $exist = $this->cart()->get($productId);
            $title = $exist ? 'Cantidad actualizada' : 'Producto agregado';

            if ($cant > 0) {
                $proposed = $this->getCurrentCartQuantities();
                $proposed[$product->id] = $cant;
                $stockError = $this->validateCombinedCartStock($proposed);
                if ($stockError !== null) {
                    $this->dispatchBrowserEvent('warning', $stockError);
                    $this->dispatchBrowserEvent('syncPosQtyInput', [
                        'id' => (int) $productId,
                        'qty' => $exist ? (int) $exist->quantity : 0,
                    ]);
                    return;
                }
            }

            $this->cart()->remove($productId);

            if ($cant > 0) {
                $this->cart()->add($product->id, $product->name, $product->price, $cant, [
                    'image' => $product->image,
                    'barcode' => $product->barcode,
                    'type' => $product->type,
                    'pieces_per_package' => (int) $product->pieces_per_package,
                ]);
            }

            $revoked = $this->revalidateAppliedPromotions();
            $this->recalculateTotals();

            if ($revoked) {
                $this->dispatchBrowserEvent('warning', 'Se retiró una promoción porque el carrito ya no cumple las condiciones');
            } elseif ($cant > 0) {
                $this->dispatchBrowserEvent('success', $title);
            } else {
                $this->dispatchBrowserEvent('success', 'Producto eliminado');
            }
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al modificar la cantidad del producto');
            activity()->withProperties([
                'key' => "Error al modificar la cant del producto",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "updateQuantity",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al modificar la cant del producto");
        }
    }

    public function removeItem($productId)
    {
        $this->cart()->remove($productId);
        $revoked = $this->revalidateAppliedPromotions();
        $this->recalculateTotals();

        if ($revoked) {
            $this->dispatchBrowserEvent('warning', 'Producto eliminado y se retiró la promoción asociada');
        } else {
            $this->dispatchBrowserEvent('success', 'Producto eliminado');
        }
    }

    public function decreaseQuantity($productId)
    {
        try {
            $item = $this->cart()->get($productId);
            $product = Product::find($productId);
            if (!$item || !$product) {
                return;
            }
            $this->cart()->remove($productId);

            $newQuantity = ((int) $item->quantity) - 1;

            if ($newQuantity > 0) {
                $this->cart()->add($item->id, $item->name, $item->price, $newQuantity, [
                    'image' => $product->image,
                    'barcode' => $product->barcode,
                    'type' => $product->type,
                    'pieces_per_package' => (int) $product->pieces_per_package,
                ]);
            }

            $revoked = $this->revalidateAppliedPromotions();
            $this->recalculateTotals();

            if ($revoked) {
                $this->dispatchBrowserEvent('warning', 'Se retiró una promoción porque el carrito ya no cumple las condiciones');
            } elseif ($newQuantity > 0) {
                $this->dispatchBrowserEvent('success', 'Cantidad actualizada');
            } else {
                $this->dispatchBrowserEvent('success', 'Producto eliminado');
            }
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al modificar la cantidad del producto');
            activity()->withProperties([
                'key' => "Error al modificar la cant del producto",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "decreaseQuantity",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al modificar la cant del producto");
        }
    }

    public function clearCart()
    {
        $this->resetSaleState(false);
        $this->dispatchBrowserEvent('success', 'Carrito vacío');
    }

    public function saveSale()
    {
        $this->revalidateAppliedPromotions();
        $this->recalculateTotals();

        $pct = is_numeric($this->discount_for_purchase_quantity) ? (float) $this->discount_for_purchase_quantity : 0;
        if ($pct < 0 || $pct > $this->max_discount_percent) {
            $this->dispatchBrowserEvent('warning', 'El porcentaje máximo de descuento por venta es: ' . $this->max_discount_percent . '%');
            return;
        }

        $payableTotal = max(0, round($this->total - $this->total_discount, 2));

        if ($this->itemsQuantity <= 0 || $this->total <= 0) {
            $this->dispatchBrowserEvent('warning', 'Agrega productos a la venta');
            return;
        }

        if ($payableTotal > 0 && (float) $this->efectivo <= 0) {
            $this->dispatchBrowserEvent('warning', 'Ingrese el efectivo');
            return;
        }

        if ($payableTotal > (float) $this->efectivo) {
            $this->dispatchBrowserEvent('warning', 'El efectivo debe ser mayor o igual al total a pagar ($' . number_format($payableTotal, 2) . ')');
            return;
        }

        $this->change = round((float) $this->efectivo - $payableTotal, 2);

        DB::beginTransaction();

        try {
            $items = $this->cart()->getContent();

            // Re-validar stock acumulado con bloqueo pesimista (incluyendo Paquete + Pieza en el mismo carrito)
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
                if ($rootProd && (int) $rootProd->stock < $needed) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('warning', 'Stock insuficiente para ' . $rootProd->name . ' (disponible: ' . $rootProd->stock . ')');
                    return;
                }
            }

            $sale = Sale::create([
                'sale_code' => 'POS-' . now()->format('ymdHis'),
                'total_before_discounts' => $this->cart()->getTotal(),
                'total' => $payableTotal,
                'items' => $this->cart()->getTotalQuantity(),
                'cash' => $this->efectivo,
                'change' => $this->change,
                'give_away' => $this->give_away,
                'discount_for_gift_products' => $this->discount_for_gift_products,
                'discount_for_purchase_quantity' => $this->total_discount,
                'gift_products' => $this->gift_products,
                'client_id' => $this->client ? $this->client->id : null,
                'seller_id' => Auth::id(),
                'date' => now(),
            ]);

            if ($sale) {
                foreach ($items as $item) {
                    SaleDetail::create([
                        'price' => $item->price,
                        'quantity' => $item->quantity,
                        'product_id' => $item->id,
                        'sale_id' => $sale->id,
                    ]);

                    $product = Product::with(['piece', 'package'])->lockForUpdate()->find($item->id);
                    $qty = (int) $item->quantity;

                    if ($product->type == 'Paquete') {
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

                        if ($product->package && $product->package->pieces_per_package > 0) {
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

            $this->lastSaleId = $sale->id;

            // Solo intentar impresión térmica local si se habilita explícitamente en Windows
            if (PHP_OS_FAMILY === 'Windows' && env('POS_WINDOWS_PRINTER')) {
                $this->print($sale->id);
            }

            $this->resetSaleState(true);
            $this->dispatchBrowserEvent('success', 'Venta registrada con éxito (#' . $sale->id . ')');
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', 'Error al registrar la venta');
            activity()->withProperties([
                'key' => "Error al guardar la venta",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "saveSale",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al guardar la venta");
        }
    }

    public function print($sale_id)
    {
        try {
            $printerName = env('POS_WINDOWS_PRINTER', 'ECMP2');
            $sale = Sale::with('client')->find($sale_id);
            if (!$sale) {
                return;
            }
            $saleDetails = SaleDetail::with('product')->where('sale_id', $sale->id)->get();
            $connector = new WindowsPrintConnector($printerName);
            $printer = new Printer($connector);

            $printer->text("\n\n");

            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text("DISTRIBUIDORA ARCOX\n\n");

            $printer->setJustification(Printer::JUSTIFY_RIGHT);
            $printer->text(date("Y-m-d H:i:s") . "\n\n");

            $printer->setJustification(Printer::JUSTIFY_LEFT);
            $printer->text("Atendio: " . (Auth::user()->name ?? '') . "\n\n");

            if ($sale->client) {
                $printer->setJustification(Printer::JUSTIFY_LEFT);
                $printer->text("Cliente: " . $sale->client->name . "\n\n");
            }

            foreach ($saleDetails as $detail) {
                $lineTotal = round(((float) $detail->quantity * (float) $detail->price) - (float) ($detail->discount ?? 0), 2);
                $prodName = $detail->product ? $detail->product->name : ('Producto #' . $detail->product_id);

                $printer->setJustification(Printer::JUSTIFY_LEFT);
                $printer->text($detail->quantity . " x " . number_format($detail->price, 2) . " " . $prodName . "\n");

                $printer->setJustification(Printer::JUSTIFY_RIGHT);
                $printer->text(' $' . number_format($lineTotal, 2) . "\n");
            }

            $printer->text("\n");
            $printer->setJustification(Printer::JUSTIFY_RIGHT);
            if ($sale->give_away || $sale->discount_for_purchase_quantity > 0) {
                $printer->text('Total sin descuentos: $' . number_format($sale->total_before_discounts, 2) . "\n");
            }

            if ($sale->give_away) {
                $printer->text('Descuento prod. regalado: $' . number_format($sale->discount_for_gift_products, 2) . "\n");
                $printer->text('Articulos regalados: ' . $sale->gift_products . "\n");
            }

            if ($sale->discount_for_purchase_quantity > 0) {
                $printer->text('Descuento de compra: $' . number_format($sale->discount_for_purchase_quantity, 2) . "\n");
            }

            $printer->text('Total a pagar: $' . number_format($sale->total, 2) . "\n");
            $printer->text('Efectivo: $' . number_format($sale->cash, 2) . "\n");
            $printer->text('Cambio: $' . number_format($sale->change, 2) . "\n\n\n\n");

            $printer->cut();
            $printer->close();
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al imprimir el ticket');
            activity()->withProperties([
                'key' => "Error al imprimir el ticket",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "print",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al imprimir el ticket");
        }
    }

    protected function isPromotionAlreadyApplied(int $promotionDetailId): bool
    {
        return in_array($promotionDetailId, array_column($this->appliedPromotions, 'id'), true);
    }

    public function addPromotion($promotionDetailId)
    {
        try {
            $promotionDetail = PromotionDetail::with(['promotion', 'promotionProducts', 'product'])
                ->where('id', $promotionDetailId)
                ->first();

            if (!$promotionDetail || !$promotionDetail->promotion) {
                $this->dispatchBrowserEvent('warning', 'Promoción no encontrada');
                return;
            }

            switch ($promotionDetail->promotion->code) {
                case 'CPxP':
                    $this->cpxp($promotionDetail->product_id, $promotionDetail->id);
                    break;
                case 'CxP':
                    $this->cxp($promotionDetail->product_id, $promotionDetail->id);
                    break;
                default:
                    $this->dispatchBrowserEvent('warning', 'Tipo de promoción no soportado en punto de venta');
                    break;
            }
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al validar el tipo de promoción');
            activity()->withProperties([
                'key' => "Error al validar el tipo de promoción",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "addPromotion",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al validar el tipo de promoción");
        }
    }

    public function cpxp($productId, $promotionDetailId)
    {
        try {
            $promotionDetailId = (int) $promotionDetailId;
            if ($this->isPromotionAlreadyApplied($promotionDetailId)) {
                $this->dispatchBrowserEvent('warning', 'La promoción ya fue aplicada');
                return;
            }

            $promotionDetail = PromotionDetail::with(['promotion', 'promotionProducts.product', 'product'])
                ->where('id', $promotionDetailId)
                ->first();
            $cartItem = $this->cart()->get($productId);

            if (!$promotionDetail || !$cartItem || !$promotionDetail->total_items || $promotionDetail->total_items <= 0) {
                $this->dispatchBrowserEvent('warning', 'La promoción no aplica en esta compra');
                return;
            }

            // Descontar unidades previamente regaladas de ese mismo producto al calcular calificación
            $alreadyGiftedSameProduct = 0;
            foreach ($this->appliedPromotions as $ap) {
                foreach ($ap['gifts'] ?? [] as $g) {
                    if ((int) $g['product_id'] === (int) $productId) {
                        $alreadyGiftedSameProduct += (int) $g['qty'];
                    }
                }
            }

            $paidQty = max(0, (int) $cartItem['quantity'] - $alreadyGiftedSameProduct);
            $times = (int) floor($paidQty / (int) $promotionDetail->total_items);
            if ($times <= 0) {
                $this->dispatchBrowserEvent('warning', 'La promoción no aplica en esta compra');
                return;
            }

            // Validar stock combinado (Pieza + Paquete) para todos los productos de regalo
            $proposed = $this->getCurrentCartQuantities();
            $giftRecords = [];
            foreach ($promotionDetail->promotionProducts as $giftProduct) {
                if (!$giftProduct->product) {
                    continue;
                }
                $gid = (int) $giftProduct->product->id;
                $proposed[$gid] = ($proposed[$gid] ?? 0) + $times;
                $giftRecords[] = [
                    'product_id' => $gid,
                    'qty' => $times,
                    'price' => (float) $giftProduct->product->price,
                    'model' => $giftProduct->product,
                ];
            }

            if (empty($giftRecords)) {
                $this->dispatchBrowserEvent('warning', 'Esta promoción no tiene productos de regalo válidos');
                return;
            }

            $stockError = $this->validateCombinedCartStock($proposed);
            if ($stockError !== null) {
                $this->dispatchBrowserEvent('warning', $stockError);
                return;
            }

            $storedGifts = [];
            foreach ($giftRecords as $gift) {
                $gp = $gift['model'];
                $this->cart()->add($gp->id, $gp->name, $gp->price, $gift['qty'], [
                    'image' => $gp->image,
                    'barcode' => $gp->barcode,
                    'type' => $gp->type,
                    'pieces_per_package' => (int) $gp->pieces_per_package,
                ]);
                $storedGifts[] = [
                    'product_id' => $gift['product_id'],
                    'qty' => $gift['qty'],
                    'price' => $gift['price'],
                ];
            }

            $this->appliedPromotions[] = [
                'id' => $promotionDetailId,
                'code' => 'CPxP',
                'product_id' => (int) $productId,
                'required_paid_qty' => $times * (int) $promotionDetail->total_items,
                'amount' => 0,
                'gifts' => $storedGifts,
            ];

            $this->recalculateTotals();
            $this->dispatchBrowserEvent('success', 'Se aplicó la promoción');
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al aplicar la promoción');
            activity()->withProperties([
                'key' => "Error al aplicar la promoción",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "cpxp",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al aplicar la promoción");
        }
    }

    public function cxp($productId, $promotionDetailId)
    {
        try {
            $promotionDetailId = (int) $promotionDetailId;
            if ($this->isPromotionAlreadyApplied($promotionDetailId)) {
                $this->dispatchBrowserEvent('warning', 'La promoción ya fue aplicada');
                return;
            }

            $promotionDetail = PromotionDetail::with(['promotion', 'promotionProducts.product', 'product'])
                ->where('id', $promotionDetailId)
                ->first();
            $qualifyingTotal = max(0, (float) $this->cart()->getTotal() - (float) $this->discount_for_gift_products);

            if (!$promotionDetail || $qualifyingTotal < (float) $promotionDetail->amount) {
                $this->dispatchBrowserEvent('warning', 'La promoción no aplica en esta compra');
                return;
            }

            $proposed = $this->getCurrentCartQuantities();
            $giftRecords = [];
            foreach ($promotionDetail->promotionProducts as $giftProduct) {
                if (!$giftProduct->product) {
                    continue;
                }
                $gid = (int) $giftProduct->product->id;
                $proposed[$gid] = ($proposed[$gid] ?? 0) + 1;
                $giftRecords[] = [
                    'product_id' => $gid,
                    'qty' => 1,
                    'price' => (float) $giftProduct->product->price,
                    'model' => $giftProduct->product,
                ];
            }

            if (empty($giftRecords)) {
                $this->dispatchBrowserEvent('warning', 'Esta promoción no tiene productos de regalo válidos');
                return;
            }

            $stockError = $this->validateCombinedCartStock($proposed);
            if ($stockError !== null) {
                $this->dispatchBrowserEvent('warning', $stockError);
                return;
            }

            $storedGifts = [];
            foreach ($giftRecords as $gift) {
                $gp = $gift['model'];
                $this->cart()->add($gp->id, $gp->name, $gp->price, 1, [
                    'image' => $gp->image,
                    'barcode' => $gp->barcode,
                    'type' => $gp->type,
                    'pieces_per_package' => (int) $gp->pieces_per_package,
                ]);
                $storedGifts[] = [
                    'product_id' => $gift['product_id'],
                    'qty' => 1,
                    'price' => $gift['price'],
                ];
            }

            $this->appliedPromotions[] = [
                'id' => $promotionDetailId,
                'code' => 'CxP',
                'product_id' => 0,
                'required_paid_qty' => 0,
                'amount' => (float) $promotionDetail->amount,
                'gifts' => $storedGifts,
            ];

            $this->recalculateTotals();
            $this->dispatchBrowserEvent('success', 'Se aplicó la promoción');
        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', 'Error al aplicar la promoción');
            activity()->withProperties([
                'key' => "Error al aplicar la promoción",
                'component' => 'app\Http\Livewire\Sales\Sales.php',
                'function' => "cxp",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al aplicar la promoción");
        }
    }
}
