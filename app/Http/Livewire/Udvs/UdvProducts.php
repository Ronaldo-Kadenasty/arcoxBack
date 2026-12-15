<?php

namespace App\Http\Livewire\Udvs;

use App\Models\CargoDetail;
use App\Models\Product;
use App\Models\Udv;
use App\Models\UdvProduct;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class UdvProducts extends Component
{
    protected $listeners = ['updateComponent' => '$refresh'];

    public $udv;
    public $items = [];
    public $total = 0;
    public $itemsQuantity = 0;
    public $pendingToLoad = 0;
    public $search = '';

    public function mount($udv_id)
    {
        $this->udv = Udv::with('products')->where('id', $udv_id)->first();
        if (!$this->udv) {
            abort(404);
        }

        $this->loadItemsFromDatabase();
    }

    public function loadItemsFromDatabase()
    {
        $this->udv->refresh();
        $this->udv->load('products');
        $this->items = [];

        // Agrupar por old_product_id para no perder stock si existen filas duplicadas históricas
        $grouped = $this->udv->products->groupBy('old_product_id');

        foreach ($grouped as $oldProductId => $group) {
            $stockSum = (int) $group->sum('stock');
            if ($stockSum <= 0) {
                continue;
            }

            $latest = $group->sortByDesc('id')->first();
            $this->items[$oldProductId] = [
                'product_id' => (int) $oldProductId,
                'name' => $latest->name,
                'price' => (float) $latest->price,
                'image' => $latest->image,
                'barcode' => $latest->barcode,
                'udv_max_stock' => (int) $latest->udv_max_stock,
                'initial_stock' => $stockSum,
                'quantity' => $stockSum,
                'to_load' => 0,
                'is_existing' => true,
            ];
        }

        $this->recalculateTotals();
    }

    protected function recalculateTotals()
    {
        $total = 0;
        $qty = 0;
        $pending = 0;

        foreach ($this->items as $item) {
            $total += ((float) $item['price']) * ((int) $item['quantity']);
            $qty += (int) $item['quantity'];
            $pending += (int) $item['to_load'];
        }

        $this->total = $total;
        $this->itemsQuantity = $qty;
        $this->pendingToLoad = $pending;
    }

    protected function getWarehouseAvailable(Product $product): int
    {
        return $product->type == 'Paquete' ? (int) $product->total_package : (int) $product->stock;
    }

    protected function getExistingUdvStock(int $productId): int
    {
        return (int) UdvProduct::where('old_product_id', $productId)
            ->where('udv_id', $this->udv->id)
            ->sum('stock');
    }

    protected function getMaxAllowedForUdv(Product $product): int
    {
        $udvProduct = UdvProduct::where('old_product_id', $product->id)
            ->where('udv_id', $this->udv->id)
            ->latest('id')
            ->first();

        return (int) ($udvProduct ? $udvProduct->udv_max_stock : $product->udv_max_stock);
    }

    public function render()
    {
        $cart = collect($this->items)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);
        $products = Product::orderBy('name')->get();

        if ($this->search !== '') {
            $term = $this->search;
            $cart = $cart->filter(function ($item) use ($term) {
                return stripos($item['name'], $term) !== false
                    || stripos((string) $item['barcode'], $term) !== false;
            });
        }

        return view('livewire.udvs.udv-products', compact('cart', 'products'));
    }

    public function ScanCode($code, $type, $cant = 1)
    {
        $this->dispatchBrowserEvent('resetCodeUdvInput');
        $cant = max(1, (int) $cant);
        $code = trim((string) $code);

        if ($code === '') {
            return;
        }

        $product = $type == 'code'
            ? Product::where('barcode', $code)->first()
            : Product::where('name', $code)->first();

        if (!$product) {
            $this->dispatchBrowserEvent('warning', 'El producto no está registrado');
            return;
        }

        if (isset($this->items[$product->id])) {
            $this->increaseQuantity($product->id, $cant);
            return;
        }

        $existingStock = $this->getExistingUdvStock($product->id);
        $maxStock = $this->getMaxAllowedForUdv($product);
        $targetQty = $existingStock + $cant;

        if ($maxStock > 0 && $targetQty > $maxStock) {
            $this->dispatchBrowserEvent('warning', 'El Stock máximo permitido de este producto es: ' . $maxStock);
            return;
        }

        $available = $this->getWarehouseAvailable($product);
        if ($available < $cant) {
            $this->dispatchBrowserEvent('warning', 'Stock insuficiente en almacén (disponible: ' . $available . ')');
            return;
        }

        $this->items[$product->id] = [
            'product_id' => (int) $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'image' => $product->image,
            'barcode' => $product->barcode,
            'udv_max_stock' => $maxStock,
            'initial_stock' => $existingStock,
            'quantity' => $targetQty,
            'to_load' => $cant,
            'is_existing' => $existingStock > 0,
        ];

        $this->recalculateTotals();
        $this->dispatchBrowserEvent('success', 'Producto agregado para cargar');
    }

    public function increaseQuantity($productId, $cant = 1)
    {
        $cant = max(1, (int) $cant);
        $product = Product::find($productId);

        if (!$product || !isset($this->items[$productId])) {
            $this->dispatchBrowserEvent('error', 'Producto no encontrado');
            return;
        }

        $item = $this->items[$productId];
        $newQty = (int) $item['quantity'] + $cant;
        $newToLoad = $newQty - (int) $item['initial_stock'];
        $maxStock = (int) $item['udv_max_stock'];

        if ($maxStock > 0 && $newQty > $maxStock) {
            $this->dispatchBrowserEvent('warning', 'El Stock máximo permitido de este producto es: ' . $maxStock);
            return;
        }

        $available = $this->getWarehouseAvailable($product);
        if ($available < $newToLoad) {
            $this->dispatchBrowserEvent('warning', 'Stock insuficiente en almacén (disponible: ' . $available . ')');
            return;
        }

        $this->items[$productId]['quantity'] = $newQty;
        $this->items[$productId]['to_load'] = $newToLoad;
        $this->recalculateTotals();
        $this->dispatchBrowserEvent('success', 'Cantidad actualizada');
    }

    public function updateQuantity($productId, $cant = 1)
    {
        $product = Product::find($productId);

        if (!$product || !isset($this->items[$productId])) {
            $this->dispatchBrowserEvent('error', 'Producto no encontrado');
            return;
        }

        $newQty = (int) $cant;
        $item = $this->items[$productId];
        $initialStock = (int) $item['initial_stock'];
        $maxStock = (int) $item['udv_max_stock'];

        if ($newQty < $initialStock) {
            $this->dispatchBrowserEvent('warning', 'No puedes remover stock ya cargado en la UDV (' . $initialStock . ')');
            return;
        }

        if ($newQty <= 0) {
            if (!$item['is_existing']) {
                unset($this->items[$productId]);
                $this->recalculateTotals();
                $this->dispatchBrowserEvent('success', 'Producto removido de la carga');
            }
            return;
        }

        if ($maxStock > 0 && $newQty > $maxStock) {
            $this->dispatchBrowserEvent('warning', 'El Stock máximo permitido de este producto es: ' . $maxStock);
            return;
        }

        $newToLoad = $newQty - $initialStock;
        $available = $this->getWarehouseAvailable($product);
        if ($newToLoad > $available) {
            $this->dispatchBrowserEvent('warning', 'Stock insuficiente en almacén (disponible: ' . $available . ')');
            return;
        }

        $this->items[$productId]['quantity'] = $newQty;
        $this->items[$productId]['to_load'] = $newToLoad;
        $this->recalculateTotals();
        $this->dispatchBrowserEvent('success', 'Cantidad actualizada');
    }

    public function decreaseQuantity($productId)
    {
        if (!isset($this->items[$productId])) {
            return;
        }

        $item = $this->items[$productId];
        $newQty = (int) $item['quantity'] - 1;

        if ($newQty < (int) $item['initial_stock']) {
            $this->dispatchBrowserEvent('warning', 'No puedes remover stock ya cargado en la UDV');
            return;
        }

        if ($newQty <= 0) {
            unset($this->items[$productId]);
            $this->recalculateTotals();
            $this->dispatchBrowserEvent('success', 'Producto removido de la carga');
            return;
        }

        $this->items[$productId]['quantity'] = $newQty;
        $this->items[$productId]['to_load'] = $newQty - (int) $item['initial_stock'];
        $this->recalculateTotals();
        $this->dispatchBrowserEvent('success', 'Cantidad actualizada');
    }

    public function removeItem($productId)
    {
        if (!isset($this->items[$productId])) {
            return;
        }

        $item = $this->items[$productId];

        if ($item['is_existing']) {
            if ($item['to_load'] > 0) {
                $this->items[$productId]['quantity'] = $item['initial_stock'];
                $this->items[$productId]['to_load'] = 0;
                $this->recalculateTotals();
                $this->dispatchBrowserEvent('success', 'Se canceló la carga pendiente de este producto');
            } else {
                $this->dispatchBrowserEvent('warning', 'No puedes remover stock existente en la UDV');
            }
            return;
        }

        unset($this->items[$productId]);
        $this->recalculateTotals();
        $this->dispatchBrowserEvent('success', 'Producto eliminado de la carga');
    }

    public function updateMaxStock($productId, $cant = 10)
    {
        $max = (int) $cant;
        if ($max < 1) {
            $this->dispatchBrowserEvent('warning', 'El Max Stock debe ser mayor o igual a 1');
            return;
        }

        $product = Product::find($productId);
        if (!$product) {
            $this->dispatchBrowserEvent('error', 'Producto no encontrado');
            return;
        }

        $updated = UdvProduct::where('old_product_id', $productId)
            ->where('udv_id', $this->udv->id)
            ->update(['udv_max_stock' => $max]);

        if ($updated === 0) {
            $product->udv_max_stock = $max;
            $product->save();
        }

        if (isset($this->items[$productId])) {
            $this->items[$productId]['udv_max_stock'] = $max;
        }

        $this->dispatchBrowserEvent('success', 'Se actualizó el Max Stock de ' . $product->name);
    }

    public function clearCart()
    {
        $this->loadItemsFromDatabase();
        $this->dispatchBrowserEvent('success', 'Carga pendiente cancelada y restaurada desde BD');
    }

    public function loadUdv()
    {
        $itemsToLoad = collect($this->items)->filter(fn ($item) => (int) $item['to_load'] > 0);

        if ($itemsToLoad->isEmpty()) {
            $this->dispatchBrowserEvent('warning', 'No has agregado stock nuevo para cargar');
            return;
        }

        DB::beginTransaction();

        try {
            // Bloquear y validar stock real en almacén antes de modificar (incluyendo Paquete + Pieza en el mismo lote)
            $lockedProducts = [];
            $piecesDemandByRootPiece = [];

            foreach ($itemsToLoad as $item) {
                $productId = (int) $item['product_id'];
                $toLoad = (int) $item['to_load'];

                $product = Product::with(['piece', 'package'])->lockForUpdate()->find($productId);
                if (!$product) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('error', 'Producto #' . $productId . ' no encontrado en almacén');
                    return;
                }

                $lockedProducts[$productId] = $product;

                if ($product->type == 'Paquete') {
                    if (!$product->pieces_per_package || $product->pieces_per_package <= 0) {
                        DB::rollBack();
                        $this->dispatchBrowserEvent('error', 'El paquete ' . $product->name . ' no tiene piezas por paquete válidas');
                        return;
                    }
                    $rootPieceId = $product->piece_id ?: $product->id;
                    $piecesDemandByRootPiece[$rootPieceId] = ($piecesDemandByRootPiece[$rootPieceId] ?? 0) + ($toLoad * (int) $product->pieces_per_package);
                } else {
                    $piecesDemandByRootPiece[$product->id] = ($piecesDemandByRootPiece[$product->id] ?? 0) + $toLoad;
                }
            }

            // Verificar que ningún producto en almacén quede en negativo
            foreach ($piecesDemandByRootPiece as $rootId => $neededPieces) {
                $rootProduct = $lockedProducts[$rootId] ?? Product::lockForUpdate()->find($rootId);
                if ($rootProduct && $rootProduct->stock < $neededPieces) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('warning', 'Stock insuficiente en almacén para ' . $rootProduct->name . ' (disponible: ' . $rootProduct->stock . ' pzas, solicitado: ' . $neededPieces . ' pzas)');
                    return;
                }
            }

            // Aplicar deltas reales por old_product_id (inmune a cambios de barcode y ventas móviles concurrentes)
            foreach ($itemsToLoad as $item) {
                $productId = (int) $item['product_id'];
                $toLoad = (int) $item['to_load'];
                $product = $lockedProducts[$productId];

                $udvProduct = UdvProduct::where('old_product_id', $product->id)
                    ->where('udv_id', $this->udv->id)
                    ->lockForUpdate()
                    ->latest('id')
                    ->first();

                $addedPieces = $product->type == 'Paquete'
                    ? $toLoad * (int) $product->pieces_per_package
                    : 0;

                if (!$udvProduct) {
                    UdvProduct::create([
                        'old_product_id' => $product->id,
                        'slug' => $product->slug,
                        'name' => $product->name,
                        'description' => $product->description,
                        'stock' => $toLoad,
                        'udv_max_stock' => (int) ($item['udv_max_stock'] ?: $product->udv_max_stock),
                        'barcode' => $product->barcode,
                        'net_cost' => $product->net_cost,
                        'price' => $product->price,
                        'pieces_per_package' => $product->pieces_per_package,
                        'image' => $product->image,
                        'type' => $product->type == 'Paquete' ? 'package' : 'piece',
                        'piece_barcode' => ($product->type == 'Paquete' && $product->piece) ? $product->piece->barcode : null,
                        'total_pieces' => $addedPieces,
                        'category_id' => $product->category_id,
                        'udv_id' => $this->udv->id,
                    ]);
                } else {
                    $udvProduct->stock = (int) $udvProduct->stock + $toLoad;
                    $udvProduct->total_pieces = $product->type == 'Paquete'
                        ? (int) $udvProduct->total_pieces + $addedPieces
                        : 0;
                    $udvProduct->barcode = $product->barcode;
                    $udvProduct->name = $product->name;
                    $udvProduct->slug = $product->slug;
                    $udvProduct->description = $product->description;
                    $udvProduct->price = $product->price;
                    $udvProduct->net_cost = $product->net_cost;
                    $udvProduct->image = $product->image;
                    $udvProduct->save();
                }

                // Descontar exactamente $toLoad del almacén y sincronizar pieza/paquete
                $product->refresh();
                if ($product->type == 'Paquete') {
                    $newStock = max(0, (int) $product->stock - $addedPieces);
                    $newPackages = (int) floor($newStock / (int) $product->pieces_per_package);
                    $product->stock = $newStock;
                    $product->total_package = $newPackages;
                    $product->save();

                    if ($product->piece) {
                        $piece = Product::lockForUpdate()->find($product->piece_id);
                        if ($piece) {
                            $piece->stock = $newStock;
                            $piece->total_package = $newPackages;
                            $piece->save();
                        }
                    }
                } else {
                    $newStock = max(0, (int) $product->stock - $toLoad);
                    $product->stock = $newStock;

                    if ($product->package && $product->package->pieces_per_package > 0) {
                        $newPackages = (int) floor($newStock / (int) $product->package->pieces_per_package);
                        $product->total_package = $newPackages;
                        $product->save();

                        $pkg = Product::lockForUpdate()->find($product->package->id);
                        if ($pkg) {
                            $pkg->stock = $newStock;
                            $pkg->total_package = $newPackages;
                            $pkg->save();
                        }
                    } else {
                        $product->save();
                    }
                }

                CargoDetail::create([
                    'total' => $toLoad * (float) $product->price,
                    'items' => $toLoad,
                    'product_id' => $product->id,
                    'udv_id' => $this->udv->id,
                ]);
            }

            DB::commit();

            $this->loadItemsFromDatabase();
            $this->dispatchBrowserEvent('success', 'Carga registrada con éxito');
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al cargar producto en la Unidad de venta",
                'component' => 'app\Http\Livewire\Udvs\UdvProducts.php',
                'function' => "loadUdv",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al cargar producto en la Unidad de venta");
        }
    }
}
