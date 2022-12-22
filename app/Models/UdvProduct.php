<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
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

    protected function type(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value = $value == 'piece' ? 'Pieza' : 'Paquete',
        );
    }

    public function udv() { // Obtiene los datos de su Usuario
        return $this->belongsTo(Udv::class, 'udv_id');
    }

    public function category() { // Obtiene los datos de su Usuario
        return $this->belongsTo(Category::class);
    }

    // public function piece() { 
    //     return $this->belongsTo(UdvProduct::class, 'piece_id');
    // }

    /** Relaciones uno a uno */
    // public function package() { 
    //     return $this->hasOne(UdvProduct::class, 'piece_id');
    // }

}
