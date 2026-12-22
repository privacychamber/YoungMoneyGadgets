<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WishlistShare extends Model
{
    protected $guarded = [];
    protected $casts = [
        'product_slugs_snapshot' => 'array',
        'revoked_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function isValid(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }
        if ($this->expires_at && $this->expires_at->isPast()) {
            return false;
        }
        return true;
    }
}
