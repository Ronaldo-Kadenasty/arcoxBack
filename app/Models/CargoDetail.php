<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CargoDetail extends Model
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
        return $this->belongsTo(Udv::class);
    }

    public function product() {
        return $this->belongsTo(Product::class);
    }


}
