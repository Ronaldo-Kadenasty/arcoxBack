<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromotionProduct extends Model
{
    use HasFactory;

    protected $guarded = [
        'id',
    ];

    public function promotionDetail() {
        return $this->belongsTo(PromotionDetail::class);
    }

    public function product() {
        return $this->belongsTo(Product::class);
    }
}
