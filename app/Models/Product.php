<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    /**
     * Harga yang tampil di kartu = harga satuan bawaan; bila tidak ada, satuan termurah.
     * Dipakai untuk urutan dan filter harga (tabel `products` harus bernama `products` dalam query).
     */
    public const LIST_PRICE_SQL = '(COALESCE('
        . '(SELECT pu.price FROM product_units pu WHERE pu.product_id = products.id AND pu.is_default = 1 LIMIT 1), '
        . '(SELECT MIN(pu2.price) FROM product_units pu2 WHERE pu2.product_id = products.id)))';

    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'search_keywords',
        'image_path',
        'base_unit',
        'stock_qty',
        'sold_count',
        'rating_avg',
        'reviews_count',
        'min_stock_alert',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'rating_avg' => 'decimal:2',
        ];
    }

    /**
     * Semua foto untuk galeri detail produk, berurutan menurut satuan (varian) lalu urutan foto di satuan itu.
     * Butuh relasi `units` sudah dimuat. Bila belum ada foto per satuan, foto sampul lama dipakai sebagai cadangan.
     *
     * @return list<array{path: string, unit_id: int|null, label: string}>
     */
    public function gallerySlides(): array
    {
        $slides = [];

        foreach ($this->units as $unit) {
            foreach ($unit->galleryPaths() as $path) {
                $slides[] = ['path' => $path, 'unit_id' => $unit->id, 'label' => (string) $unit->unit_name];
            }
        }

        if (! $slides && $this->image_path) {
            $slides[] = ['path' => $this->image_path, 'unit_id' => null, 'label' => ''];
        }

        return $slides;
    }

    public function getReviewsAvgRatingAttribute(): float
    {
        return (float) ($this->attributes['rating_avg'] ?? 0);
    }

    /**
     * Pencarian toleran: setiap kata harus cocok dengan nama, alias (search_keywords), atau nama kategori.
     * Karakter khusus LIKE (% dan _) di-escape agar diperlakukan sebagai teks biasa.
     */
    public function scopeMatchingSearch(Builder $query, string $text): Builder
    {
        $tokens = collect(preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [])
            ->map(fn(string $token) => mb_substr($token, 0, 40))
            ->take(6);

        foreach ($tokens as $token) {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $token) . '%';

            $query->where(function (Builder $q) use ($like) {
                $q->whereRaw("products.name LIKE ? ESCAPE '!'", [$like])
                    ->orWhereRaw("products.search_keywords LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('category', fn(Builder $c) => $c->whereRaw("categories.name LIKE ? ESCAPE '!'", [$like]));
            });
        }

        return $query;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(ProductUnit::class)->orderBy('conversion_qty');
    }

    public function defaultUnit(): HasOne
    {
        return $this->hasOne(ProductUnit::class)->where('is_default', true);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)
            ->where('moderation_status', 'approved')
            ->latest();
    }

    public function recalculateRating(): void
    {
        $stats = $this->reviews()
            ->where('moderation_status', 'approved')
            ->selectRaw('COALESCE(ROUND(AVG(rating), 2), 0) as avg_rating, COUNT(*) as total_reviews')
            ->first();

        $this->update([
            'rating_avg' => $stats->avg_rating ?? 0,
            'reviews_count' => (int) ($stats->total_reviews ?? 0),
        ]);
    }

    public function stockLogs(): HasMany
    {
        return $this->hasMany(StockLog::class)->latest();
    }

    public function recordStockLog(string $type, int $qtyChange, ?string $reference = null, ?string $notes = null): void
    {
        $this->stockLogs()->create([
            'type' => $type,
            'qty_change' => $qtyChange,
            'stock_after' => max(0, (int) $this->stock_qty),
            'reference' => $reference,
            'notes' => $notes,
        ]);
    }

    public function hasStockFor(ProductUnit $unit, int $qty = 1): bool
    {
        return $this->stock_qty >= ($unit->conversion_qty * $qty);
    }

    public function getFormattedStockAttribute(): string
    {
        if ($this->base_unit === 'gram' && $this->stock_qty >= 1000) {
            return rtrim(rtrim(number_format($this->stock_qty / 1000, 2, ',', '.'), '0'), ',') . ' kg';
        }

        return number_format($this->stock_qty, 0, ',', '.') . ' ' . $this->base_unit;
    }
}