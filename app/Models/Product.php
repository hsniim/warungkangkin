<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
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

    public function getReviewsAvgRatingAttribute(): float
    {
        return (float) ($this->attributes['rating_avg'] ?? 0);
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