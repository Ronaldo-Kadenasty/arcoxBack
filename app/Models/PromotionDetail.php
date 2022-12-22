<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromotionDetail extends Model
{
    use HasFactory;

    protected $guarded = [
        'id',
    ];

    // Relacion uno a uno inversa
    public function promotion() {
        return $this->belongsTo(Promotion::class);
    }

    public function product() {
        return $this->belongsTo(Product::class);
    }

    public function promotionProducts() {
        return $this->hasMany(PromotionProduct::class);
    }

}
