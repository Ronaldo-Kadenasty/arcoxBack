<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SaleDetail extends Model
{
    use HasFactory;

    protected $guarded = [
        'id',
    ];

    // Relacion uno a uno inversa
    public function sale() {
        return $this->belongsTo(Sale::class);
    }
}
