<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Variant extends Model
{
    protected $guarded = [];

    protected $casts = [
        'dimensions_cm' => 'array',
        'cod_eligible' => 'boolean',
        'is_active' => 'boolean',
        'is_demo' => 'boolean',
        'price_paise' => 'integer',
        'mrp_paise' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function inventoryLevels(): HasMany
    {
        return $this->hasMany(InventoryLevel::class);
    }

    public function defaultLevel(): HasOne
    {
        return $this->hasOne(InventoryLevel::class);
    }

    public function availableQty(): int
    {
        if ($this->relationLoaded('inventoryLevels')) {
            return max(0, (int) $this->inventoryLevels->sum('available_qty'));
        }
        return max(0, (int) $this->inventoryLevels()->sum('available_qty'));
    }

    public function stockState(): string
    {
        $avail = $this->availableQty();
        if ($avail <= 0) {
            return 'out_of_stock';
        }
        return $avail <= 5 ? 'low_stock' : 'in_stock';
    }
}
