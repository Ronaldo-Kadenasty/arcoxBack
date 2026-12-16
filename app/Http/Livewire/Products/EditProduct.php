<?php

namespace App\Http\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use App\Models\UdvProduct;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;
use Throwable;

class EditProduct extends Component
{
    use WithFileUploads;

    public $product, $name, $description, $stock, $barcode, $net_cost, $price, $category_id, $image, $tempImg, $profit_percentage;

    protected $messages = [
        'name.required' => 'El nombre es requerido.',
        'name.unique' => 'El nombre de este producto ya existe.',
        'description.required' => 'La descripción es requerida.',
        'stock.required' => 'La cantidad es requerida.',
        'stock.integer' => 'La cantidad debe ser un número entero.',
        'stock.min' => 'La cantidad no puede ser negativa.',
        'barcode.required' => 'El código de barras es requerido.',
        'barcode.unique' => 'El código de barras ya existe.',
        'price.required' => 'El precio es requerido.',
        'price.numeric' => 'El precio debe ser un número.',
        'price.min' => 'El precio no puede ser negativo.',
        'category_id.required' => 'La categoría es requerida.',
        'category_id.exists' => 'La categoría seleccionada no existe.',
        'image.required' => 'La imagen es requerida.',
        'image.image' => 'El archivo debe ser una imagen.',
        'image.mimes' => 'El formato de la imagen debe ser jpeg, jpg o png.',
        'image.max' => 'La imagen debe pesar menos de 1mb.',
        'profit_percentage.required' => 'El porcentaje de ganancia del producto es requerido.',
        'profit_percentage.numeric' => 'El porcentaje de ganancia debe ser numérico (sin símbolo %).',
        'profit_percentage.min' => 'El porcentaje de ganancia no puede ser negativo.',
    ];

    public function mount($product_id)
    {
        $this->product = Product::where('id', $product_id)->first();
        if (!$this->product) {
            abort(404);
        }
        $this->name = $this->product->name;
        $this->description = $this->product->description;
        $this->stock = $this->product->stock;
        $this->barcode = $this->product->barcode;
        $this->net_cost = $this->product->net_cost;
        $this->price = $this->product->price;
        $this->profit_percentage = $this->product->profit_percentage;
        $this->category_id = $this->product->category_id;
        $this->image = $this->product->image;
        $this->tempImg = $this->product->image;
    }

    public function render()
    {
        $categories = Category::orderBy('name')->get();

        $netCost = is_numeric($this->net_cost) ? (float) $this->net_cost : 0.0;
        $pct = is_numeric($this->profit_percentage) && (float) $this->profit_percentage >= 0
            ? (float) $this->profit_percentage
            : 0.0;
        $suggestedPrice = $netCost > 0 ? ceil((($netCost * $pct) / 100) + $netCost) : null;

        $equivalentPackages = null;
        if ($this->product->type == 'Paquete' && (int) $this->product->pieces_per_package > 0 && is_numeric($this->stock)) {
            $equivalentPackages = (int) floor(max(0, (int) $this->stock) / (int) $this->product->pieces_per_package);
        }

        return view('livewire.products.edit-product', compact('categories', 'suggestedPrice', 'equivalentPackages'));
    }

    public function update()
    {
        $rules = [
            'name' => 'required|unique:products,name,' . $this->product->id,
            'description' => 'required',
            'stock' => 'required|integer|min:0',
            'barcode' => 'required|unique:products,barcode,' . $this->product->id,
            'price' => 'required|numeric|min:0',
            'category_id' => 'required|exists:categories,id',
            'profit_percentage' => 'required|numeric|min:0',
        ];

        if (!is_string($this->image) && isset($this->image)) {
            $rules['image'] = 'image|mimes:jpeg,png,jpg|max:1024';
        }

        $this->validate($rules);

        $slug = Str::slug($this->name);
        if (Product::where('slug', $slug)->where('id', '!=', $this->product->id)->exists()) {
            $this->addError('name', 'Ya existe un producto con un nombre equivalente.');
            return;
        }

        $oldBarcode = $this->product->barcode;

        DB::beginTransaction();
        try {
            $this->product->slug = $slug;
            $this->product->name = $this->name;
            $this->product->description = $this->description;
            $this->product->stock = (int) $this->stock;
            $this->product->barcode = $this->barcode;
            $this->product->price = $this->price;
            $this->product->profit_percentage = $this->profit_percentage;
            $this->product->category_id = $this->category_id;

            // Recalcular total_package y sincronizar pieza/paquete vinculado al editar stock
            if ($this->product->type == 'Paquete' && $this->product->pieces_per_package > 0) {
                $totalPackage = (int) floor($this->product->stock / $this->product->pieces_per_package);
                $this->product->total_package = $totalPackage;
                if ($this->product->piece) {
                    $this->product->piece->stock = $this->product->stock;
                    $this->product->piece->total_package = $totalPackage;
                    $this->product->piece->save();
                }
            } elseif ($this->product->type == 'Pieza' && $this->product->package && $this->product->package->pieces_per_package > 0) {
                $totalPackage = (int) floor($this->product->stock / $this->product->package->pieces_per_package);
                $this->product->total_package = $totalPackage;
                $this->product->package->stock = $this->product->stock;
                $this->product->package->total_package = $totalPackage;
                $this->product->package->save();
            }

            if (!is_string($this->image) && isset($this->image)) {
                $file = $this->image;
                $fileExtension = $file->getClientOriginalExtension();
                $filename = date("Ymd-His-") . Str::random(6) . '.' . $fileExtension;

                $this->image->storeAs('images_products/', $filename);

                if ($this->tempImg != null) {
                    $oldPath = public_path($this->tempImg);
                    if (file_exists($oldPath)) {
                        @unlink($oldPath);
                    }
                }

                $this->product->image = 'images_products/' . $filename;
            }

            $this->product->update();

            // Sincronizar en todas las UDVs por old_product_id (y NO por el nuevo barcode)
            $udv_products = UdvProduct::where('old_product_id', $this->product->id)->get();
            foreach ($udv_products as $udv_product) {
                $udv_product->barcode = $this->product->barcode;
                $udv_product->price = $this->product->price;
                $udv_product->name = $this->product->name;
                $udv_product->slug = $this->product->slug;
                $udv_product->description = $this->product->description;
                $udv_product->image = $this->product->image;
                $udv_product->category_id = $this->product->category_id;
                $udv_product->update();
            }

            // Si cambió el código de barras de una pieza, actualizar piece_barcode en paquetes de UDV
            if ($this->product->type == 'Pieza' && $oldBarcode !== $this->product->barcode) {
                UdvProduct::where('piece_barcode', $oldBarcode)->update([
                    'piece_barcode' => $this->product->barcode,
                ]);
            }

            DB::commit();

            return redirect('products');
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al editar un producto",
                'component' => 'app\Http\Livewire\Products\EditProduct.php',
                'function' => "update",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al editar un producto");
        }
    }
}
