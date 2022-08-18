<?php

namespace App\Http\Livewire\Denominations;

use App\Models\Denomination;
use Livewire\Component;
use Livewire\WithPagination;

class Denominations extends Component
{
    use WithPagination;
    
    protected $paginationTheme = 'bootstrap';

    public function render()
    {
        $denominations = Denomination::latest('id')->paginate(15);
        return view('livewire.denominations.denominations', compact('denominations'));
    }
}
