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
    public function seller() { 
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function products() {
        return $this->hasMany(UdvProduct::class);
    }
    
    public function cargoDetails() {
        return $this->hasMany(CargoDetail::class);
    }

}
