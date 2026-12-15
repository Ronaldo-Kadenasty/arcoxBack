<?php

namespace App\Http\Livewire\Categories;

use App\Models\Category;
use Livewire\Component;
use Throwable;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;

class AddCategory extends Component
{
    use WithFileUploads;

    public $name, $description, $image;

    protected $messages = [
        'name.required' => 'El nombre es requerido.',
        'description.required' => 'La descripción es requerida.',
        'image.required' => 'La imagen es requerida.',
        'image.image' => 'El archivo debe ser una imagen.',
        'image.mimes' => 'El formato de la imagen debe ser jpeg, jpg o png.',
        'image.max' => 'La imagen debe pesar menos de 1mb.',
    ];

    public function render()
    {
        return view('livewire.categories.add-category');
    }

    public function save() {
        $rules = [
            'name' => 'required',
            'description' => 'required',
        ];

        if (isset($this->image)) {
            $rules['image'] = 'image|mimes:jpeg,png,jpg|max:1024';
        }

        $this->validate($rules);
        
        try {
            $category = new Category;
            $category->slug = Str::slug($this->name);
            $category->name = $this->name;
            $category->description = $this->description;

            if(isset($this->image)) {
                $file = $this->image;
                $fileExtension = $file->getClientOriginalExtension();
                $filename = date("Ymd-hisa.").$fileExtension;

                $this->image->storeAs('images_categories/', $filename);
                $category->image = 'images_categories/'.$filename;
               
            }   
        
            $category->save();
            
            return redirect('categories');

        } catch (Throwable $th) {
            $this->dispatchBrowserEvent('error', $th->getMessage());
            activity()->withProperties([
                'key' => "Error al crear una categoria",
                'component' => 'app\Http\Livewire\Categories\AddCategory.php',
                'function' => "save",
                'error' => $th->getMessage(). ' - Linea ' .$th->getLine()
            ])->log("Error al crear una categoria");   
        }
        
    }
} 
