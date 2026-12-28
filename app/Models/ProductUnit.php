<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductUnit extends Model
{
    /** Jumlah foto maksimal per satuan/varian jual. */
    public const MAX_PHOTOS = 3;

    protected $fillable = ['product_id', 'unit_name', 'conversion_qty', 'price', 'is_default', 'images'];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_default' => 'boolean',
            'images' => 'array',
        ];
    }

    /**
     * Foto satuan ini berurutan (maksimal MAX_PHOTOS).
     *
     * @return list<string>
     */
    public function galleryPaths(): array
    {
        $images = is_array($this->images) ? $this->images : [];

        return collect($images)
            ->filter(fn($path) => is_string($path) && $path !== '')
            ->unique()
            ->take(self::MAX_PHOTOS)
            ->values()
            ->all();
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}