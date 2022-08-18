<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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

    public function details() {
        return $this->hasMany(SaleDetail::class);
    }
}
