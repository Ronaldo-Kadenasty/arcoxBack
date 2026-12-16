<?php

namespace App\Http\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use App\Models\Providers;
use App\Models\SaleDetail;
use App\Models\UdvProduct;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class Products extends Component
{
    public const PAGE_STEP = 30;

    public $perPage = self::PAGE_STEP;
    public $category_id = '';
    public $provider_id = '';
    public $typeFilter = '';
    public $product = '';
    public $stockFilter = '';
    public $sortBy = 'recent';

    public function updated($propertyName)
    {
        if (in_array($propertyName, ['category_id', 'provider_id', 'typeFilter', 'product', 'stockFilter', 'sortBy'], true)) {
            $this->perPage = self::PAGE_STEP;
        }
    }

    public function setStockFilter($filter)
    {
        if (in_array($filter, ['', 'out', 'low'], true)) {
            $this->stockFilter = $filter;
            $this->perPage = self::PAGE_STEP;
        }
    }

    public function loadMore()
    {
        $this->perPage += self::PAGE_STEP;
    }

    public function showAll()
    {
        $this->perPage = 10000;
    }

    protected function applyBaseFilters($query)
    {
        $term = trim((string) $this->product);

        return $query
            ->when($this->category_id !== '' && $this->category_id !== null, function ($q) {
                $q->where('category_id', $this->category_id);
            })
            ->when($this->provider_id !== '' && $this->provider_id !== null, function ($q) {
                $q->where('provider_id', $this->provider_id);
            })
            ->when(in_array($this->typeFilter, ['piece', 'package'], true), function ($q) {
                $q->where('type', $this->typeFilter);
            })
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . $term . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('name', 'LIKE', $like)
                        ->orWhere('barcode', 'LIKE', $like);
                });
            });
    }

    public function render()
    {
        // Contadores rápidos (respetan filtros activos de categoría, proveedor, tipo y búsqueda)
        $countsRow = $this->applyBaseFilters(Product::query())
            ->selectRaw("
                COUNT(*) as all_count,
                SUM(CASE WHEN (CASE WHEN type = 'package' THEN total_package ELSE stock END) <= 0 THEN 1 ELSE 0 END) as out_count,
                SUM(CASE WHEN (CASE WHEN type = 'package' THEN total_package ELSE stock END) > 0 AND (CASE WHEN type = 'package' THEN total_package ELSE stock END) <= 10 THEN 1 ELSE 0 END) as low_count
            ")
            ->first();

        $stockCounts = [
            'all' => (int) ($countsRow->all_count ?? 0),
            'out' => (int) ($countsRow->out_count ?? 0),
            'low' => (int) ($countsRow->low_count ?? 0),
        ];

        $filteredTotal = $this->stockFilter === 'out'
            ? $stockCounts['out']
            : ($this->stockFilter === 'low' ? $stockCounts['low'] : $stockCounts['all']);

        // Consulta optimizada: solo relaciones usadas + SUM(losses) directo en SQL
        $query = $this->applyBaseFilters(
            Product::with(['category:id,name', 'provider:id,name'])
                ->withSum('losses', 'loss')
        );

        if ($this->stockFilter === 'out') {
            $query->whereRaw("(CASE WHEN type = 'package' THEN total_package ELSE stock END) <= 0");
        } elseif ($this->stockFilter === 'low') {
            $query->whereRaw("(CASE WHEN type = 'package' THEN total_package ELSE stock END) > 0 AND (CASE WHEN type = 'package' THEN total_package ELSE stock END) <= 10");
        }

        switch ($this->sortBy) {
            case 'stock_asc':
                $query->orderByRaw("(CASE WHEN type = 'package' THEN total_package ELSE stock END) ASC")
                    ->orderBy('name', 'asc');
                break;
            case 'stock_desc':
                $query->orderByRaw("(CASE WHEN type = 'package' THEN total_package ELSE stock END) DESC")
                    ->orderBy('name', 'asc');
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            default:
                $query->latest('id');
                break;
        }

        $products = $query->limit($this->perPage)->get();
        $hasMore = $products->count() < $filteredTotal;

        // Stock total en UDVs para los productos cargados actualmente (1 sola consulta agrupada)
        $visibleProductIds = $products->pluck('id')->all();
        $udvStockMap = !empty($visibleProductIds)
            ? UdvProduct::whereIn('old_product_id', $visibleProductIds)
                ->selectRaw('old_product_id, SUM(stock) as total_stock')
                ->groupBy('old_product_id')
                ->pluck('total_stock', 'old_product_id')
            : collect();

        $categories = Category::orderBy('name')->get(['id', 'name']);
        $providers = Providers::orderBy('name')->get(['id', 'name']);

        $hasActiveFilters = trim((string) $this->product) !== ''
            || $this->category_id !== ''
            || $this->provider_id !== ''
            || $this->typeFilter !== ''
            || $this->stockFilter !== ''
            || $this->sortBy !== 'recent';

        return view('livewire.products.products', compact(
            'products',
            'categories',
            'providers',
            'stockCounts',
            'filteredTotal',
            'hasMore',
            'udvStockMap',
            'hasActiveFilters'
        ));
    }

    public function resetFilters()
    {
        $this->category_id = '';
        $this->provider_id = '';
        $this->typeFilter = '';
        $this->product = '';
        $this->stockFilter = '';
        $this->sortBy = 'recent';
        $this->perPage = self::PAGE_STEP;
    }

    public function deleteProduct($productId)
    {
        if (!auth()->user()->can('Eliminar productos')) {
            $this->dispatchBrowserEvent('error', 'No tienes permiso para eliminar productos');
            return;
        }

        DB::beginTransaction();

        try {
            $product = Product::with('package')->where('id', $productId)->first();
            if (!$product) {
                DB::rollBack();
                $this->dispatchBrowserEvent('warning', 'Producto no encontrado');
                return;
            }

            $idsToRemove = [$product->id];
            if ($product->package) {
                $idsToRemove[] = $product->package->id;
            }

            // Bloquear borrado si el producto (o su paquete vinculado) tiene ventas históricas para evitar borrado en cascada
            $salesCount = SaleDetail::whereIn('product_id', $idsToRemove)->count();
            if ($salesCount > 0) {
                DB::rollBack();
                $this->dispatchBrowserEvent(
                    'warning',
                    'No se puede eliminar: este producto tiene ' . $salesCount . ' registro(s) en el historial de ventas.'
                );
                return;
            }

            UdvProduct::whereIn('old_product_id', $idsToRemove)->delete();
            $product->delete();
            DB::commit();
            $this->dispatchBrowserEvent('success', 'Producto eliminado del almacén y UDVs');
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', 'Error al eliminar un producto');
            activity()->withProperties([
                'key' => "Error al eliminar un producto",
                'component' => 'app\Http\Livewire\Products\Products.php',
                'function' => "deleteProduct",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al eliminar un producto");
        }
    }
}
