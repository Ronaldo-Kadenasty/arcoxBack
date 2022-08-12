<?php

namespace App\Http\Livewire\Dashboard;

use App\Models\Category;
use PDF;
use Livewire\Component;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Support\Facades\Auth;

class Dashboard extends Component
{
    public function render()
    {
        $categories = Category::get();
        return view('livewire.dashboard.dashboard', compact('categories'));
    }

    
}
