<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bundle extends Model
{
    protected $guarded = [];
    protected $casts = ['is_active' => 'boolean'];

    public function slots(): HasMany
    {
        return $this->hasMany(BundleSlot::class)->orderBy('sort_order');
    }
}
