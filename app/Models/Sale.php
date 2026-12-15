<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class Sale extends Model
{
    use HasFactory;

    protected $guarded = [
        'id',
    ];

    public function seller() {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function client() {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function udv() {
        return $this->belongsTo(Udv::class);
    }

    public function details() {
        return $this->hasMany(SaleDetail::class);
    }

    protected function total(): Attribute
    {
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
