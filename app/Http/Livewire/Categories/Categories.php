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
        if (!auth()->user()->can('Eliminar categorias')) {
            $this->dispatchBrowserEvent('error', 'No tienes permiso para eliminar categorías.');
            return;
        }

        $category = Category::find($category_id);
        if (!$category) {
            $this->dispatchBrowserEvent('warning', 'Categoría no encontrada.');
            return;
        }

        if ($category->products()->exists()) {
            $this->dispatchBrowserEvent('error', 'No se puede eliminar la categoría, ya que contiene productos.');
        } elseif ($category->providers()->exists()) {
            $this->dispatchBrowserEvent('error', 'No se puede eliminar la categoría, ya que tiene proveedores asignados.');
        } else {
            $category->delete();
            $this->dispatchBrowserEvent('success', 'Categoria eliminada');
        }
    }
}
