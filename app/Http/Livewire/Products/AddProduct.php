<?php

namespace App\Http\Livewire\Products;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;
use Throwable;

class AddProduct extends Component
{
    use WithFileUploads;

    public $name, $description, $barcode, $category_id, $image, $type, $piece, $piece_id, $pieceSearch = '', $pieces_per_package, $profit_percentage;

    protected $messages = [
        'name.required' => 'El nombre es requerido.',
        'name.unique' => 'El nombre de este producto ya existe.',
        'description.required' => 'La descripción es requerida.',
        'barcode.required' => 'El código de barras es requerido.',
        'barcode.unique' => 'El código de barras ya existe.',
        'category_id.required' => 'La categoría es requerida.',
        'category_id.exists' => 'La categoría seleccionada no existe.',
        'image.required' => 'La imagen es requerida.',
        'image.image' => 'El archivo debe ser una imagen.',
        'image.mimes' => 'El formato de la imagen debe ser jpeg, jpg o png.',
        'image.max' => 'La imagen debe pesar menos de 1mb.',
        'type.required' => 'El tipo de producto es requerido.',
        'type.in' => 'El tipo de producto no es válido.',
        'piece_id.required' => 'Debes seleccionar la pieza vinculada al paquete.',
        'pieces_per_package.required' => 'Las piezas por paquete son requeridas.',
        'pieces_per_package.integer' => 'Las piezas por paquete deben ser un número entero.',
        'pieces_per_package.min' => 'Las piezas por paquete deben ser al menos 1.',
        'profit_percentage.required' => 'El porcentaje de ganancia del producto es requerido.',
        'profit_percentage.numeric' => 'El porcentaje de ganancia debe ser numérico (sin símbolo %).',
        'profit_percentage.min' => 'El porcentaje de ganancia no puede ser negativo.',
    ];

    public function updatedType($value)
    {
        if ($value !== 'package') {
            $this->clearPiece();
            $this->pieces_per_package = null;
        }
    }

    public function selectPiece($pieceId)
    {
        $found = Product::where('id', $pieceId)
            ->where('type', 'piece')
            ->whereDoesntHave('package')
            ->first();

        if (!$found) {
            $this->addError('piece_id', 'La pieza seleccionada no existe o ya tiene un paquete vinculado.');
            return;
        }

        $this->piece_id = (int) $found->id;
        $this->piece = $found->name;
        $this->pieceSearch = '';
        $this->resetErrorBag('piece_id');
    }

    public function clearPiece()
    {
        $this->piece_id = null;
        $this->piece = null;
        $this->pieceSearch = '';
    }

    public function render()
    {
        $categories = Category::orderBy('name')->get();
        $pieceResults = collect();

        if ($this->type === 'package') {
            $term = trim((string) $this->pieceSearch);
            if ($term !== '') {
                $like = '%' . $term . '%';
                $pieceResults = Product::where('type', 'piece')
                    ->whereDoesntHave('package')
                    ->where(function ($q) use ($like) {
                        $q->where('name', 'like', $like)
                            ->orWhere('barcode', 'like', $like);
                    })
                    ->orderBy('name')
                    ->limit(10)
                    ->get();
            }
        }

        return view('livewire.products.add-product', compact('categories', 'pieceResults'));
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|unique:products',
            'description' => 'required',
            'barcode' => 'required|unique:products',
            'category_id' => 'required|exists:categories,id',
            'image' => 'required|image|mimes:jpeg,png,jpg|max:1024',
            'type' => 'required|in:package,piece',
            'profit_percentage' => 'required|numeric|min:0',
        ]);

        $slug = Str::slug($this->name);
        if (Product::where('slug', $slug)->exists()) {
            $this->addError('name', 'Ya existe un producto con un nombre equivalente.');
            return;
        }

        $piece = null;
        if ($this->type == 'package') {
            $this->validate([
                'pieces_per_package' => 'required|integer|min:1',
            ]);

            if ($this->piece_id) {
                $piece = Product::with('package')->where('id', $this->piece_id)->where('type', 'piece')->first();
            } elseif (!empty($this->piece)) {
                $piece = Product::with('package')->where('name', $this->piece)->where('type', 'piece')->first();
            }

            if (!$piece) {
                $this->addError('piece_id', 'La pieza seleccionada no existe o no es de tipo Pieza.');
                return;
            }

            if ($piece->package) {
                $this->addError('piece_id', 'Esta pieza ya tiene un paquete vinculado (' . $piece->package->name . ').');
                return;
            }
        }

        DB::beginTransaction();
        try {
            $product = new Product;
            $product->slug = $slug;
            $product->name = $this->name;
            $product->description = $this->description;
            $product->barcode = $this->barcode;
            $product->category_id = $this->category_id;

            if (isset($this->image)) {
                $file = $this->image;
                $fileExtension = $file->getClientOriginalExtension();
                $filename = date("Ymd-His-") . Str::random(6) . '.' . $fileExtension;

                $this->image->storeAs('images_products/', $filename);
                $product->image = 'images_products/' . $filename;
            }

            $product->type = $this->type;
            $product->profit_percentage = $this->profit_percentage;

            if ($this->type == 'package' && $piece) {
                $piecesPerPkg = (int) $this->pieces_per_package;
                $totalPackages = (int) floor((int) $piece->stock / $piecesPerPkg);

                $product->piece_id = $piece->id;
                $product->pieces_per_package = $piecesPerPkg;
                $product->stock = (int) $piece->stock;
                $product->total_package = $totalPackages;

                // Mantener total_package sincronizado también en la pieza padre
                $piece->total_package = $totalPackages;
                $piece->save();
            }

            $product->save();
            DB::commit();

            return redirect('products');
        } catch (Throwable $th) {
            DB::rollBack();
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al crear un producto",
                'component' => 'app\Http\Livewire\Products\AddProduct.php',
                'function' => "save",
                'error' => $th->getMessage() . ' - Linea ' . $th->getLine()
            ])->log("Error al crear un producto");
        }
    }
}
