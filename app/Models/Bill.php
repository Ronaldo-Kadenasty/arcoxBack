<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bill extends Model
{
    use HasFactory;

    public function getRouteKeyName()
    {
        return 'slug';   
    }

    protected $guarded = [
        'id',
    ];

    public function details() {
        return $this->hasMany(ExpenseDetails::class);
    }

    public function udv() {
        return $this->belongsTo(Udv::class);
    }
}
