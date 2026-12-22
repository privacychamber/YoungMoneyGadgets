<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductSpec extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['is_filterable' => 'boolean', 'is_comparable' => 'boolean'];
}
