<?php

namespace App\Http\Livewire\Categories;

use App\Models\Category;
use Livewire\Component;
use Livewire\WithPagination;

class Categories extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public function render()
    {
        $categories = Category::latest('id')->paginate(15);
        return view('livewire.categories.categories', compact('categories'));
    }

    public function deleteCategory($category_id) {
        $category = Category::find($category_id);

        if ($category->products()->exists()) {
            $this->dispatchBrowserEvent('error', 'No se puede eliminar la categoría, ya que contiene productos.');
        } else {
            $category->delete();
            $this->dispatchBrowserEvent('success', 'Categoria eliminada');
        }
    }
}
