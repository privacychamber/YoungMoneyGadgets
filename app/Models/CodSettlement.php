<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CodSettlement extends Model
{
    protected $guarded = [];
    protected $casts = ['settled_at' => 'datetime'];
}
