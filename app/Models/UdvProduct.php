<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UdvProduct extends Model
{
    use HasFactory;
    
    public function getRouteKeyName()
    {
        return 'slug';   
    }

    protected $guarded = [
        'id',
    ];

    public function udv() { // Obtiene los datos de su Usuario
        return $this->belongsTo(Udv::class, 'udv_id');
    }

    public function category() { // Obtiene los datos de su Usuario
        return $this->belongsTo(Category::class);
    }

}
