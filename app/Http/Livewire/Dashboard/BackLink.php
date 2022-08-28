<?php

namespace App\Http\Livewire\Dashboard;

use Livewire\Component;

class BackLink extends Component
{

    public $link;

    protected $listeners = ['backlink'];

    public function mount() {
        $this->link = 'dashboard';
    }

    public function render()
    {
      
        return view('livewire.dashboard.back-link');
    }

    public function backlink($link) {
        $this->link = $link;
    }


}
