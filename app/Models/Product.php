<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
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

    //Relacion de uno a muchos
    public function losses() {
        return $this->hasMany(Loss::class);
    }


    // Relacion uno a uno inversa
    public function category() {
        return $this->belongsTo(Category::class);
    }

    // Relacion uno a uno inversa
    public function provider() {
        return $this->belongsTo(Providers::class);
    }

    public function piece() { 
        return $this->belongsTo(Product::class, 'piece_id');
    }

    /** Relaciones uno a uno */
    public function package() { 
        return $this->hasOne(Product::class, 'piece_id');
    }

  
    
}
