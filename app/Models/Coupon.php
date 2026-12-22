<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $guarded = [];
    protected $casts = [
        'stackable' => 'boolean',
        'is_active' => 'boolean',
        'expires_at' => 'datetime',
    ];
}
