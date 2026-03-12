<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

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

    public function product() {
        return $this->belongsTo(Product::class);
    }

    protected function price(): Attribute {
        if(Auth::check() && Auth::user()->hasrole('Fake Admin')) {
            $settings = Setting::where('slug','descuento-sat')->first();

            if ($settings) {
                return Attribute::make(
                    get: fn ($value) => $value - (((float)$settings->value * $value) / 100),
                );
            }
        }

        return Attribute::make(
            get: fn ($value) => $value,
        );
    }
}
