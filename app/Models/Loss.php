<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Loss extends Model
{
    use HasFactory;

    public function getRouteKeyName()
    {
        return 'slug';   
    }

    protected $guarded = [
        'id',
    ];

    // Relacion uno a uno inversa
    public function product() {
        return $this->belongsTo(Product::class);
    }
    // Relacion uno a uno inversa
    public function udv() {
        return $this->belongsTo(Udv::class);
    }
}
