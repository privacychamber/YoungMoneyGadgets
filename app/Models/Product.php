<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'compatibility' => 'array',
        'box_contents' => 'array',
        'highlights_json' => 'array',
        'faqs_json' => 'array',
        'search_aliases' => 'array',
        'compatible_product_slugs' => 'array',
        'first_published_at' => 'datetime',
        'scheduled_at' => 'datetime',
        'is_top_pick' => 'boolean',
        'is_demo' => 'boolean',
        'has_anc_verified' => 'boolean',
        'is_paid_placement' => 'boolean',
    ];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class)->withPivot('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(Variant::class)->orderBy('price_paise');
    }

    public function media(): HasMany
    {
        return $this->hasMany(Media::class)->orderBy('sort_order');
    }

    public function specs(): HasMany
    {
        return $this->hasMany(ProductSpec::class)->orderBy('sort_order');
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('status', 'approved')->latest();
    }

    public function primaryImage(): string
    {
        $m = $this->media->firstWhere('is_primary', true) ?? $this->media->first();
        if ($m && $m->path) {
            return $m->path;
        }
        return $this->variants->first()?->image_path ?: '/images/cat-earbuds.jpg';
    }

    public function secondaryImage(): ?string
    {
        $second = $this->media->skip(1)->first();
        return $second?->path ?: $this->variants->first()?->hover_image_path;
    }

    public function defaultVariant(): ?Variant
    {
        return $this->variants->first(fn (Variant $v) => $v->is_active && $v->availableQty() > 0)
            ?? $this->variants->first();
    }

    public function totalAvailableQty(): int
    {
        return (int) $this->variants->sum(fn (Variant $v) => $v->availableQty());
    }

    public function minPricePaise(): int
    {
        $active = $this->variants->where('is_active', true);
        return (int) ($active->min('price_paise') ?? 0);
    }

    public function scopeStorefrontVisible($query)
    {
        $allowDemo = (bool) config('youngmoney.allow_demo_catalog', false);
        return $query->where('status', 'published')
            ->when(!$allowDemo, fn ($q) => $q->where('is_demo', false));
    }
}
