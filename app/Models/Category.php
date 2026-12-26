<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Category extends Model
{
    protected $fillable = ['name', 'slug', 'icon', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * Kategori aktif untuk etalase (di-cache 1 jam; dibersihkan saat kategori diubah di admin).
     *
     * @return Collection<int, object{id:int,name:string,slug:string,icon:?string}>
     */
    public static function activeList(): Collection
    {
        return collect(
            Cache::remember('active_categories', 3600, function () {
                return static::where('is_active', true)
                    ->orderBy('sort_order')
                    ->get(['id', 'name', 'slug', 'icon'])
                    ->toArray();
            })
        )->map(fn(array $cat) => (object) $cat);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}