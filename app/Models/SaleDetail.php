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
        if(Auth::user()->hasrole('Fake Admin')) {
            $settings = Setting::where('column_name','Descuento')->first();

            return Attribute::make(
                get: fn ($value) => $value - (((float)$settings->discount * $value) / 100),
            );
        } else {
            return Attribute::make(
                get: fn ($value) => $value,
            );
        }
    }
}
