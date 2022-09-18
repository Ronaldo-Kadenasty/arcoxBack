<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    public function getRouteKeyName()
    {
        return 'slug';   
    }

    protected $guarded = [
        'id',
    ];

    // Relaciones uno a muchos

    public function products() {
        return $this->hasMany(Products::class);
    }

    public function providers() {
        return $this->hasMany(Providers::class);
    }
}
