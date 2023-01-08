<?php

namespace App\Http\Livewire;

use Livewire\Component;

class SectionLabel extends Component
{

    public $img = '';
    protected $listeners = ['changeLabel'];

    public function changeLabel($img) {
        $this->img = $img;
    }

    public function render()
    {
        return view('livewire.section-label');
    }
}
