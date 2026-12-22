<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_visible' => 'boolean',
        'scheduled_from' => 'datetime',
        'scheduled_until' => 'datetime',
        'payload_json' => 'array',
        'history_json' => 'array',
    ];

    public function isCurrentlyActive(): bool
    {
        if (!$this->is_visible || $this->status !== 'published') {
            return false;
        }
        $now = now();
        if ($this->scheduled_from && $this->scheduled_from->gt($now)) {
            return false;
        }
        if ($this->scheduled_until && $this->scheduled_until->lt($now)) {
            return false;
        }
        return true;
    }
}
