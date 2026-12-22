<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BundleSlot extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['required' => 'boolean'];

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'bundle_choices');
    }
}
