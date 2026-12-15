<?php

namespace App\Http\Livewire\Losses;

use App\Models\Loss;
use App\Models\Product;
use App\Models\Udv;
use App\Models\UdvProduct;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Throwable;

class Losses extends Component
{
    public $product, $loss, $concept, $udv_id;

    protected $messages = [
        'loss.required' => 'El cantidad de merma es requerida.',
        'concept.required' => 'Los detalles son requeridos.',
    ];

    public function mount($product_id)
    {
        $this->product = Product::find($product_id);
    }

    public function render()
    {
        $losses = Loss::with('udv')->where('product_id', $this->product->id)->latest('id')->paginate(15);
        $udvs = Udv::all();
        return view('livewire.losses.losses', compact('losses', 'udvs'));
    }

    public function save()
    {
        $this->validate([
            'loss' => 'required|integer|min:1',
            'concept' => 'required',
        ]);

        DB::beginTransaction();
        try {
            $isAlmacen = empty($this->udv_id);
            $udv_product = null;

            if ($isAlmacen) {
                if ($this->product->type == 'Paquete' && $this->product->total_package < $this->loss) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('warning', 'Stock insuficiente en almacén para registrar merma');
                    return;
                }

                if ($this->product->type == 'Pieza' && $this->product->stock < $this->loss) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('warning', 'Stock insuficiente en almacén para registrar merma');
                    return;
                }
            } else {
                $udv_product = UdvProduct::where('udv_id', $this->udv_id)
                    ->where('barcode', $this->product->barcode)
                    ->first();

                if (!$udv_product) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('warning', 'Este producto no existe en la UDV seleccionada');
                    return;
                }

                if ($udv_product->stock < $this->loss) {
                    DB::rollBack();
                    $this->dispatchBrowserEvent('warning', 'Stock insuficiente en la UDV para registrar merma');
                    return;
                }
            }

            $loss = new Loss;
            $loss->loss = $this->loss;
            $loss->concept = $this->concept;
            $loss->product_id = $this->product->id;
            $loss->udv_id = $isAlmacen ? null : $this->udv_id;
            $loss->save();

            if ($isAlmacen) {
                if ($this->product->type == 'Paquete') {
                    $total_package = $this->product->total_package - $this->loss;
                    $stock = $this->product->stock - ($this->loss * $this->product->pieces_per_package);

                    $this->product->total_package = $total_package;
                    $this->product->stock = $stock;

                    if ($this->product->piece) {
                        $this->product->piece->total_package = $total_package;
                        $this->product->piece->stock = $stock;
                        $this->product->piece->save();
                    }
                } else {
                    if ($this->product->package) {
                        $stock = $this->product->stock - $this->loss;
                        $package = floor($stock / $this->product->package->pieces_per_package);

                        $this->product->total_package = $package;
                        $this->product->stock = $stock;

                        $this->product->package->total_package = $package;
                        $this->product->package->stock = $stock;
                        $this->product->package->save();
                    } else {
                        $stock = $this->product->stock - $this->loss;
                        $this->product->stock = $stock;
                    }
                }

                $this->product->save();
                $this->dispatchBrowserEvent('success', 'Merma descontada de almacén');
            } else {
                if ($udv_product->type == 'Paquete') {
                    $stock = $udv_product->stock - $this->loss;
                    $total_pieces = max(0, $udv_product->total_pieces - ($this->loss * $udv_product->pieces_per_package));
                    $udv_product->stock = $stock;
                    $udv_product->total_pieces = $total_pieces;
                } else {
                    $stock = $udv_product->stock - $this->loss;
                    $udv_product->stock = $stock;
                }

                $udv_product->save();
                $this->dispatchBrowserEvent('success', 'Merma descontada de UDV');
            }

            DB::commit();
            $this->reset('loss', 'concept', 'udv_id');
            $this->dispatchBrowserEvent('success', 'Datos actualizados correctamente');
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
