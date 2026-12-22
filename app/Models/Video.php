<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Video extends Model
{
    protected $guarded = [];
    protected $casts = [
        'is_paid_placement' => 'boolean',
        'is_active' => 'boolean',
        'scheduled_from' => 'datetime',
        'scheduled_until' => 'datetime',
    ];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'video_product');
    }
}
