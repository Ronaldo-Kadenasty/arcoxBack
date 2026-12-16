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
    public $pendingTotal = 0;
    public $pendingSkus = 0;
    public $search = '';
    public $productSearch = '';
    public $scanQuantity = 1;
    public $tableFilter = 'all';
    public $lastTouchedProductId = null;

    public function mount($udv_id)
    {
        $this->udv = Udv::with('seller')->where('id', $udv_id)->first();
        if (!$this->udv) {
            abort(404);
        }

        $this->loadItemsFromDatabase();
    }

    public function loadItemsFromDatabase()
    {
        $this->udv->refresh();
        $this->udv->load('seller');
        $this->items = [];

        // Agrupar por old_product_id para no perder stock si existen filas duplicadas históricas
        $udvProducts = UdvProduct::where('udv_id', $this->udv->id)->get();
        $grouped = $udvProducts->groupBy('old_product_id');
        $masterProducts = Product::whereIn('id', $grouped->keys()->all())
            ->get()
            ->keyBy('id');

        foreach ($grouped as $oldProductId => $group) {
            $stockSum = (int) $group->sum('stock');
            if ($stockSum <= 0) {
                continue;
            }

            $latest = $group->sortByDesc('id')->first();
            $master = $masterProducts->get($oldProductId);

            $this->items[$oldProductId] = [
                'product_id' => (int) $oldProductId,
                'name' => $latest->name,
                'price' => (float) $latest->price,
                'image' => $latest->image,
                'barcode' => $latest->barcode,
                'type' => $master ? $master->type : $latest->type,
                'pieces_per_package' => (int) ($master ? $master->pieces_per_package : $latest->pieces_per_package),
                'warehouse_stock' => $master ? $this->getWarehouseAvailable($master) : 0,
                'udv_max_stock' => (int) $latest->udv_max_stock,
                'initial_stock' => $stockSum,
                'quantity' => $stockSum,
                'to_load' => 0,
                'is_existing' => true,
            ];
        }

        $this->lastTouchedProductId = null;
        $this->recalculateTotals();
    }

    protected function recalculateTotals()
    {
        $total = 0;
        $qty = 0;
        $pending = 0;
        $pendingTotal = 0;
        $pendingSkus = 0;

        foreach ($this->items as $item) {
            $price = (float) $item['price'];
            $itemQty = (int) $item['quantity'];
            $toLoad = (int) $item['to_load'];

            $total += $price * $itemQty;
            $qty += $itemQty;
            $pending += $toLoad;

            if ($toLoad > 0) {
                $pendingTotal += $price * $toLoad;
                $pendingSkus++;
            }
        }

        $this->total = $total;
        $this->itemsQuantity = $qty;
        $this->pendingToLoad = $pending;
        $this->pendingTotal = $pendingTotal;
        $this->pendingSkus = $pendingSkus;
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

    public function setTableFilter($filter)
    {
        if (in_array($filter, ['all', 'pending', 'low_stock'], true)) {
            $this->tableFilter = $filter;
        }
    }

    public function clearProductSearch()
    {
        $this->productSearch = '';
    }

    public function render()
    {
        // Refrescar stock real en almacén solo para los productos presentes en la tabla (1 consulta ligera)
        if (!empty($this->items)) {
            $warehouseMap = Product::whereIn('id', array_keys($this->items))
                ->get(['id', 'type', 'stock', 'total_package', 'pieces_per_package'])
                ->keyBy('id');

            foreach ($this->items as $productId => &$item) {
                $master = $warehouseMap->get($productId);
                if ($master) {
                    $item['warehouse_stock'] = $this->getWarehouseAvailable($master);
                    $item['type'] = $master->type;
                    $item['pieces_per_package'] = (int) $master->pieces_per_package;
                }
            }
            unset($item);
        }

        $allItems = collect($this->items)->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE);

        $counts = [
            'all' => $allItems->count(),
            'pending' => $allItems->filter(fn ($item) => (int) $item['to_load'] > 0)->count(),
            'low_stock' => $allItems->filter(fn ($item) => (int) $item['udv_max_stock'] > 0 && (int) $item['quantity'] < (int) $item['udv_max_stock'])->count(),
        ];

        $cart = $allItems;

        if ($this->tableFilter === 'pending') {
            $cart = $cart->filter(fn ($item) => (int) $item['to_load'] > 0);
        } elseif ($this->tableFilter === 'low_stock') {
            $cart = $cart->filter(fn ($item) => (int) $item['udv_max_stock'] > 0 && (int) $item['quantity'] < (int) $item['udv_max_stock']);
        }

        $tableSearch = trim((string) $this->search);
        if ($tableSearch !== '') {
            $cart = $cart->filter(function ($item) use ($tableSearch) {
                return stripos($item['name'], $tableSearch) !== false
                    || stripos((string) $item['barcode'], $tableSearch) !== false;
            });
        }

        // Búsqueda activa bajo demanda (máx. 10 resultados; evita cargar toda la tabla products en cada render)
        $searchResults = collect();
        $catalogTerm = trim((string) $this->productSearch);

        if ($catalogTerm !== '') {
            $like = '%' . $catalogTerm . '%';
            $startsWith = $catalogTerm . '%';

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
                    [$catalogTerm, $startsWith]
                )
                ->limit(10)
                ->get();

            $searchResults = $matches->map(function (Product $product) {
                $inUdv = $this->items[$product->id] ?? null;

                return [
                    'id' => (int) $product->id,
                    'name' => $product->name,
                    'barcode' => $product->barcode,
                    'price' => (float) $product->price,
                    'image' => $product->image,
                    'type' => $product->type,
                    'pieces_per_package' => (int) $product->pieces_per_package,
                    'category' => $product->category ? $product->category->name : null,
                    'warehouse_stock' => $this->getWarehouseAvailable($product),
                    'in_udv_qty' => $inUdv ? (int) $inUdv['quantity'] : 0,
                    'udv_max_stock' => $inUdv ? (int) $inUdv['udv_max_stock'] : (int) $product->udv_max_stock,
                ];
            });
        }

        return view('livewire.udvs.udv-products', compact('cart', 'searchResults', 'counts'));
    }

    protected function addProductToLoad(Product $product, int $cant): bool
    {
        $cant = max(1, $cant);

        if (isset($this->items[$product->id])) {
            return $this->increaseQuantity($product->id, $cant);
        }

        $existingStock = $this->getExistingUdvStock($product->id);
        $maxStock = $this->getMaxAllowedForUdv($product);
        $targetQty = $existingStock + $cant;

        if ($maxStock > 0 && $targetQty > $maxStock) {
            $this->dispatchBrowserEvent('warning', 'El Stock máximo permitido de este producto es: ' . $maxStock);
            return false;
        }

        $available = $this->getWarehouseAvailable($product);
        if ($available < $cant) {
            $this->dispatchBrowserEvent('warning', 'Stock insuficiente en almacén (disponible: ' . $available . ')');
            return false;
        }

        $this->items[$product->id] = [
            'product_id' => (int) $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'image' => $product->image,
            'barcode' => $product->barcode,
            'type' => $product->type,
            'pieces_per_package' => (int) $product->pieces_per_package,
            'warehouse_stock' => $available,
            'udv_max_stock' => $maxStock,
            'initial_stock' => $existingStock,
            'quantity' => $targetQty,
            'to_load' => $cant,
            'is_existing' => $existingStock > 0,
        ];

        $this->lastTouchedProductId = (int) $product->id;
        $this->recalculateTotals();
        $this->dispatchBrowserEvent('success', 'Producto agregado para cargar (+' . $cant . ')');
        return true;
    }

    public function selectProduct($productId, $cant = null)
    {
        $qty = $cant !== null ? max(1, (int) $cant) : max(1, (int) $this->scanQuantity);
        $product = Product::find($productId);

        if (!$product) {
            $this->dispatchBrowserEvent('warning', 'El producto no está registrado');
            return;
        }

        $added = $this->addProductToLoad($product, $qty);
        if ($added) {
            $this->productSearch = '';
            $this->scanQuantity = 1;
            $this->dispatchBrowserEvent('focusActiveSearch');
        }
    }

    public function ScanCode($code, $type = 'code', $cant = null)
    {
        $this->dispatchBrowserEvent('resetCodeUdvInput');
        $qty = $cant !== null ? max(1, (int) $cant) : max(1, (int) $this->scanQuantity);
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

        $added = $this->addProductToLoad($product, $qty);
        if ($added) {
            $this->scanQuantity = 1;
        }
    }

    public function increaseQuantity($productId, $cant = 1)
    {
        $cant = max(1, (int) $cant);
        $product = Product::find($productId);

        if (!$product || !isset($this->items[$productId])) {
            $this->dispatchBrowserEvent('error', 'Producto no encontrado');
            return false;
        }

        $item = $this->items[$productId];
        $newQty = (int) $item['quantity'] + $cant;
        $newToLoad = $newQty - (int) $item['initial_stock'];
        $maxStock = (int) $item['udv_max_stock'];

        if ($maxStock > 0 && $newQty > $maxStock) {
            $this->dispatchBrowserEvent('warning', 'El Stock máximo permitido de este producto es: ' . $maxStock);
            return false;
        }

        $available = $this->getWarehouseAvailable($product);
        if ($available < $newToLoad) {
            $this->dispatchBrowserEvent('warning', 'Stock insuficiente en almacén (disponible: ' . $available . ')');
            return false;
        }

        $this->items[$productId]['quantity'] = $newQty;
        $this->items[$productId]['to_load'] = $newToLoad;
        $this->items[$productId]['warehouse_stock'] = $available;
        $this->lastTouchedProductId = (int) $productId;
        $this->recalculateTotals();
        $this->dispatchBrowserEvent('success', 'Cantidad actualizada');
        return true;
    }

    public function fillToMaxStock($productId)
    {
        $product = Product::find($productId);

        if (!$product || !isset($this->items[$productId])) {
            $this->dispatchBrowserEvent('error', 'Producto no encontrado');
            return;
        }

        $item = $this->items[$productId];
        $maxStock = (int) $item['udv_max_stock'];
        $currentQty = (int) $item['quantity'];
        $initialStock = (int) $item['initial_stock'];

        if ($maxStock <= 0) {
            $this->dispatchBrowserEvent('warning', 'Define primero un Max. Stock válido para este producto');
            return;
        }

        if ($currentQty >= $maxStock) {
            $this->dispatchBrowserEvent('warning', 'Este producto ya alcanzó su Max. Stock (' . $maxStock . ')');
            return;
        }

        $available = $this->getWarehouseAvailable($product);
        $maxPossibleQty = $initialStock + $available;

        if ($maxPossibleQty <= $currentQty) {
            $this->dispatchBrowserEvent('warning', 'Stock insuficiente en almacén (disponible: ' . $available . ')');
            return;
        }

        $targetQty = min($maxStock, $maxPossibleQty);
        $addedNow = $targetQty - $currentQty;

        $this->items[$productId]['quantity'] = $targetQty;
        $this->items[$productId]['to_load'] = $targetQty - $initialStock;
        $this->items[$productId]['warehouse_stock'] = $available;
        $this->lastTouchedProductId = (int) $productId;
        $this->recalculateTotals();

        if ($targetQty < $maxStock) {
            $this->dispatchBrowserEvent('warning', 'Se cargó el máximo disponible en almacén (+' . $addedNow . '; quedó en ' . $targetQty . '/' . $maxStock . ')');
        } else {
            $this->dispatchBrowserEvent('success', 'Completado al Max. Stock (' . $maxStock . ')');
        }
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
        $this->items[$productId]['warehouse_stock'] = $available;
        $this->lastTouchedProductId = (int) $productId;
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
        $this->lastTouchedProductId = (int) $productId;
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
                $this->lastTouchedProductId = (int) $productId;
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
