<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

class SearchService
{
    private const ALIASES = [
        'airbuds' => ['earbuds', 'tws'],
        'airpods' => ['earbuds', 'tws'],
        'tws' => ['earbuds', 'wireless'],
        'smart watch' => ['smartwatch', 'watch'],
        'smartwatch' => ['smart watch', 'watch'],
        'fireboltt' => ['fire-boltt', 'fire boltt'],
        'boat' => ['boat'],
        'dashcam' => ['dash camera', 'dash'],
        'powerbank' => ['power bank'],
        'soundbar' => ['soundbars'],
        'cctv' => ['security camera'],
        'radio' => ['carvaan'],
    ];

    public function expandTerms(string $raw): array
    {
        $norm = strtolower(trim($raw));
        if ($norm === '') {
            return [];
        }
        $terms = [$norm];
        if (isset(self::ALIASES[$norm])) {
            $terms = array_merge($terms, self::ALIASES[$norm]);
        }
        foreach (preg_split('/\s+/', $norm) ?: [] as $tok) {
            if (strlen($tok) >= 2) {
                $terms[] = $tok;
                if (isset(self::ALIASES[$tok])) {
                    $terms = array_merge($terms, self::ALIASES[$tok]);
                }
            }
        }
        return array_values(array_unique($terms));
    }

    /**
     * Bounded MySQL indexed lookup first, then alias & Levenshtein typo tolerance on bounded candidate pool.
     */
    public function search(string $query, int $limit = 40): Collection
    {
        $terms = $this->expandTerms($query);
        if (empty($terms)) {
            return Product::storefrontVisible()
                ->with(['brand', 'categories', 'media', 'variants.inventoryLevels'])
                ->limit($limit)
                ->get();
        }

        // Fast indexed SQL match first
        $direct = Product::storefrontVisible()
            ->with(['brand', 'categories', 'media', 'variants.inventoryLevels'])
            ->where(function ($q) use ($terms) {
                foreach ($terms as $t) {
                    $like = '%' . $t . '%';
                    $q->orWhere('title', 'LIKE', $like)
                        ->orWhere('model', 'LIKE', $like)
                        ->orWhere('differentiator', 'LIKE', $like)
                        ->orWhere('search_aliases', 'LIKE', $like)
                        ->orWhereHas('brand', fn ($bq) => $bq->where('name', 'LIKE', $like)->orWhere('slug', 'LIKE', $like))
                        ->orWhereHas('categories', fn ($cq) => $cq->where('name', 'LIKE', $like)->orWhere('slug', 'LIKE', $like))
                        ->orWhereHas('variants', fn ($vq) => $vq->where('sku', 'LIKE', $like)->orWhere('title', 'LIKE', $like));
                }
            })
            ->limit($limit)
            ->get();

        if ($direct->isNotEmpty()) {
            return $direct;
        }

        // Bounded typo-tolerance pass (max 150 candidates — safe for shared hosting memory/CPU)
        $candidates = Product::storefrontVisible()
            ->with(['brand', 'categories', 'media', 'variants.inventoryLevels'])
            ->limit(150)
            ->get();

        return $candidates->filter(function (Product $p) use ($terms) {
            $haystack = strtolower(implode(' ', [
                $p->title,
                $p->model,
                $p->brand?->name ?? '',
                implode(' ', $p->search_aliases ?? []),
                $p->categories->pluck('name')->implode(' '),
            ]));
            $words = array_filter(preg_split('/[^a-z0-9]+/', $haystack) ?: []);
            foreach ($terms as $t) {
                if (strlen($t) < 4) {
                    continue;
                }
                $maxDist = strlen($t) >= 7 ? 2 : 1;
                foreach ($words as $w) {
                    if (abs(strlen($w) - strlen($t)) <= $maxDist && levenshtein($t, $w) <= $maxDist) {
                        return true;
                    }
                }
            }
            return false;
        })->take($limit)->values();
    }
}
