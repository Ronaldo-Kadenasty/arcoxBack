<?php

namespace App\Http\Livewire\Losses;

use App\Models\Loss;
use App\Models\Product;
use App\Models\Udv;
use App\Models\UdvProduct;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class Losses extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public $product, $loss, $concept, $udv_id = '';

    protected $messages = [
        'loss.required' => 'La cantidad de merma es requerida.',
        'loss.integer' => 'La cantidad de merma debe ser un número entero.',
        'loss.min' => 'La cantidad de merma debe ser al menos 1.',
        'concept.required' => 'Los detalles son requeridos.',
        'udv_id.exists' => 'La UDV seleccionada no existe.',
    ];

    public function mount($product_id)
    {
        $this->product = Product::find($product_id);
        if (!$this->product) {
            abort(404);
        }
    }

    public function render()
    {
        $this->product->refresh();

        $losses = Loss::with('udv')
            ->where('product_id', $this->product->id)
            ->latest('id')
            ->paginate(15);

        $udvs = Udv::orderBy('name')->get();

        $warehouseStock = $this->product->type == 'Paquete'
            ? (int) $this->product->total_package
            : (int) $this->product->stock;

        $selectedUdvStock = null;
        if (!empty($this->udv_id)) {
            $selectedUdvStock = (int) UdvProduct::where('udv_id', $this->udv_id)
                ->where('old_product_id', $this->product->id)
                ->sum('stock');
        }

        return view('livewire.losses.losses', compact('losses', 'udvs', 'warehouseStock', 'selectedUdvStock'));
    }

    public function save()
    {
        $this->validate([
            'loss' => 'required|integer|min:1',
            'concept' => 'required|string|max:1000',
            'udv_id' => 'nullable|exists:udvs,id',
        ]);

        $lossQty = (int) $this->loss;
        $isAlmacen = empty($this->udv_id);

        DB::beginTransaction();
        try {
            if ($isAlmacen) {
                $product = Product::with(['piece', 'package'])->lockForUpdate()->find($this->product->id);
                if (!$product) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('error', 'Producto no encontrado');
                    return;
                }

                if ($product->type == 'Paquete') {
                    if (!$product->pieces_per_package || $product->pieces_per_package <= 0) {
                        DB::rollBack();
                        $this->dispatchBrowserEvent('error', 'El paquete no tiene piezas por paquete válidas');
                        return;
                    }
                    if ((int) $product->total_package < $lossQty) {
                        DB::rollBack();
                        $this->dispatchBrowserEvent('warning', 'Stock insuficiente en almacén (disponible: ' . (int) $product->total_package . ')');
                        return;
                    }
                } else {
                    if ((int) $product->stock < $lossQty) {
                        DB::rollBack();
                        $this->dispatchBrowserEvent('warning', 'Stock insuficiente en almacén (disponible: ' . (int) $product->stock . ')');
                        return;
                    }
                }

                $lossRecord = new Loss;
                $lossRecord->loss = $lossQty;
                $lossRecord->concept = $this->concept;
                $lossRecord->product_id = $product->id;
                $lossRecord->udv_id = null;
                $lossRecord->save();

                if ($product->type == 'Paquete') {
                    $piecesPerPkg = (int) $product->pieces_per_package;
                    $newStock = max(0, (int) $product->stock - ($lossQty * $piecesPerPkg));
                    $newTotalPackage = (int) floor($newStock / $piecesPerPkg);

                    $product->stock = $newStock;
                    $product->total_package = $newTotalPackage;

                    if ($product->piece) {
                        $piece = Product::lockForUpdate()->find($product->piece_id);
                        if ($piece) {
                            $piece->stock = $newStock;
                            $piece->total_package = $newTotalPackage;
                            $piece->save();
                        }
                    }
                } else {
                    $newStock = max(0, (int) $product->stock - $lossQty);
                    $product->stock = $newStock;

                    if ($product->package && $product->package->pieces_per_package > 0) {
                        $newTotalPackage = (int) floor($newStock / (int) $product->package->pieces_per_package);
                        $product->total_package = $newTotalPackage;

                        $pkg = Product::lockForUpdate()->find($product->package->id);
                        if ($pkg) {
                            $pkg->stock = $newStock;
                            $pkg->total_package = $newTotalPackage;
                            $pkg->save();
                        }
                    }
                }

                $product->save();
                $this->product = $product;
            } else {
                // Buscar por old_product_id (inmune a cambios de código de barras y duplicados históricos)
                $udvProducts = UdvProduct::where('udv_id', $this->udv_id)
                    ->where('old_product_id', $this->product->id)
                    ->lockForUpdate()
                    ->orderByDesc('stock')
                    ->orderByDesc('id')
                    ->get();

                if ($udvProducts->isEmpty()) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('warning', 'Este producto no existe en la UDV seleccionada');
                    return;
                }

                $availableInUdv = (int) $udvProducts->sum('stock');
                if ($availableInUdv < $lossQty) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('warning', 'Stock insuficiente en la UDV seleccionada (disponible: ' . $availableInUdv . ')');
                    return;
                }

                $lossRecord = new Loss;
                $lossRecord->loss = $lossQty;
                $lossRecord->concept = $this->concept;
                $lossRecord->product_id = $this->product->id;
                $lossRecord->udv_id = $this->udv_id;
                $lossRecord->save();

                $remaining = $lossQty;
                foreach ($udvProducts as $udvProd) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $rowStock = (int) $udvProd->stock;
                    if ($rowStock <= 0) {
                        continue;
                    }

                    $deduct = min($rowStock, $remaining);
                    $udvProd->stock = $rowStock - $deduct;
                    if ($udvProd->type == 'Paquete' && (int) $udvProd->pieces_per_package > 0) {
                        $udvProd->total_pieces = max(0, (int) $udvProd->total_pieces - ($deduct * (int) $udvProd->pieces_per_package));
                    }
                    $udvProd->save();
                    $remaining -= $deduct;
                }
            }

            DB::commit();
            $this->reset('loss', 'concept');
            $this->udv_id = '';
            $this->resetPage();
            $this->dispatchBrowserEvent(
                'success',
                $isAlmacen ? 'Merma registrada y descontada del almacén' : 'Merma registrada y descontada de la UDV'
            );
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al agregar mermas",
                'component' => 'app\Http\Livewire\Losses\Losses.php',
                'function' => "save",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al agregar mermas");
        }
    }
}
