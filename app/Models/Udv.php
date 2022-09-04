<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Udv extends Model
{
    use HasFactory;

    public function getRouteKeyName()
    {
        return 'slug';   
    }

    protected $guarded = [
        'id',
    ];


    /** Relaciones uno a uno inversa */
    public function seller() { // Vendedor
        return $this->belongsTo(User::class, 'seller_id');
    }

    /** Relaciones uno a muchos inversa */
    public function products() { //Inventario
        return $this->hasMany(UdvProduct::class);
    }
    
    public function cargoDetails() { //Historial de cargamentos
        return $this->hasMany(CargoDetail::class);
    }

    public function losses() { //Mermas de la unidad
        return $this->hasMany(Loss::class);
    }

}
