<?php

namespace App\Http\Livewire\Categories;

use App\Models\Category;
use Livewire\Component;
use Throwable;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;

class EditCategory extends Component
{
    use WithFileUploads;

    public $category, $name, $description, $image, $tempImg;

    protected $messages = [
        'name.required' => 'El nombre es requerido.',
        'description.required' => 'La descripción es requerida.',
        'image.required' => 'La imagen es requerida.',
        'image.image' => 'El archivo debe ser una imagen.',
        'image.mimes' => 'El formato de la imagen debe ser jpeg, jpg o png.',
        'image.max' => 'La imagen debe pesar menos de 1mb.',
    ];

    public function mount($category_id) { 
        $this->category = Category::where('id', $category_id)->first();
        if (!$this->category) {
            abort(404);
        }
        $this->name = $this->category->name;
        $this->description = $this->category->description;
        $this->image = $this->category->image;
        $this->tempImg = $this->category->image;
    }

    public function render()
    {
        return view('livewire.categories.edit-category');
    }

    public function update() {
        $rules = [
            'name' => 'required',
            'description' => 'required',
        ];

        if ($this->image != $this->category->image && isset($this->image) && !is_string($this->image)) {
            $rules['image'] = 'image|mimes:jpeg,png,jpg|max:1024';
        }

        $this->validate($rules);
        
        try {
            $this->category->slug = Str::slug($this->name);
            $this->category->name = $this->name;
            $this->category->description = $this->description;

            if($this->image != $this->category->image && isset($this->image) && !is_string($this->image)) { 
                $file = $this->image;
                $fileExtension = $file->getClientOriginalExtension();
                $filename = date("Ymd-hisa.").$fileExtension;

                $this->image->storeAs('images_categories/', $filename);
                if($this->tempImg != null) {
                    $oldPath = public_path($this->tempImg);
                    if(file_exists($oldPath)) {
                        @unlink($oldPath);
                    }
                }

                $this->category->image = 'images_categories/'.$filename;
            }

            $this->category->update();
            
            return redirect('categories');

        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al editar la categoria",
                'component' => 'app\Http\Livewire\Categories\EditCategory.php',
                'function' => "update",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al editar la categoria");   
        }
        
    }
}
