<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Sorotan Beranda yang ringan: hanya ID yang di-cache (5 menit), sedangkan harga dan stok kartu
 * selalu diambil segar lewat satu query whereIn. Rak yang terlalu sedikit isinya disembunyikan.
 */
class HomeHighlightService
{
      public const CACHE_KEY = 'home_highlight_ids';
      private const CACHE_TTL = 300;
      private const SHELF_SIZE = 8;
      private const CATEGORY_SHELVES = 3;
      private const CATEGORY_SHELF_SIZE = 6;
      private const MIN_BESTSELLERS = 3;
      private const MIN_NEWEST = 3;
      private const MIN_CATEGORY = 2;
      public const CHEAP_LIMIT = 5000;

      public function __construct(private readonly ProductSavingsService $savings) {}

      /**
       * @return array{
       *   bestsellers: Collection<int, Product>,
       *   newest: Collection<int, Product>,
       *   categories: array<int, array{category: object, products: Collection<int, Product>}>,
       *   chips: array{bestseller: bool, cheap: bool, saving: bool}
       * }
       */
      public function get(): array
      {
            $ids = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, fn() => $this->collectIds());

            $all = collect($ids['bestsellers'])->merge($ids['newest'])
                  ->merge(collect($ids['categories'])->flatMap(fn(array $shelf) => $shelf['ids']))
                  ->unique()
                  ->values();

            $products = $all->isEmpty()
                  ? collect()
                  : Product::query()
                  ->whereIn('id', $all)
                  ->where('is_active', true)
                  ->with(['category', 'units'])
                  ->get()
                  ->keyBy('id');

            $pick = fn(array $list) => collect($list)->map(fn($id) => $products->get($id))->filter()->values();

            $seen = collect();
            $take = function (Collection $items, int $min, int $max) use (&$seen): Collection {
                  $fresh = $items->reject(fn($p) => $seen->contains($p->id))->take($max)->values();

                  if ($fresh->count() < $min) {
                        return collect();
                  }

                  $seen = $seen->merge($fresh->pluck('id'));

                  return $fresh;
            };

            $bestsellers = $take($pick($ids['bestsellers']), self::MIN_BESTSELLERS, self::SHELF_SIZE);
            $newest = $take($pick($ids['newest']), self::MIN_NEWEST, self::SHELF_SIZE);

            $categories = [];
            foreach ($ids['categories'] as $shelf) {
                  $items = $take($pick($shelf['ids']), self::MIN_CATEGORY, self::CATEGORY_SHELF_SIZE);

                  if ($items->isNotEmpty()) {
                        $categories[] = ['category' => (object) $shelf['category'], 'products' => $items];
                  }
            }

            return [
                  'bestsellers' => $bestsellers,
                  'newest' => $newest,
                  'categories' => $categories,
                  'chips' => [
                        'bestseller' => $ids['has_bestseller'],
                        'cheap' => $ids['has_cheap'],
                        'saving' => $ids['has_saving'],
                  ],
            ];
      }

      /** @return array<string, mixed> */
      private function collectIds(): array
      {
            $inStock = fn() => Product::query()->where('is_active', true)->where('stock_qty', '>', 0);

            $bestsellers = $inStock()->where('sold_count', '>', 0)
                  ->orderByDesc('sold_count')->orderBy('name')
                  ->limit(self::SHELF_SIZE)->pluck('id')->map(fn($id) => (int) $id)->all();

            // Pengambilan lebih banyak agar setelah dedup dengan rak lain tetap cukup
            $newest = $inStock()->orderByDesc('id')
                  ->limit(self::SHELF_SIZE * 2)->pluck('id')->map(fn($id) => (int) $id)->all();

            $categories = [];
            foreach (Category::activeList() as $category) {
                  if (count($categories) >= self::CATEGORY_SHELVES) {
                        break;
                  }

                  $ids = $inStock()->where('category_id', $category->id)
                        ->orderByDesc('sold_count')->orderBy('name')
                        ->limit(self::CATEGORY_SHELF_SIZE * 2)->pluck('id')->map(fn($id) => (int) $id)->all();

                  if (count($ids) >= self::MIN_CATEGORY) {
                        $categories[] = [
                              'category' => ['id' => $category->id, 'name' => $category->name, 'slug' => $category->slug, 'icon' => $category->icon],
                              'ids' => $ids,
                        ];
                  }
            }

            return [
                  'bestsellers' => $bestsellers,
                  'newest' => $newest,
                  'categories' => $categories,
                  'has_bestseller' => count($bestsellers) >= self::MIN_BESTSELLERS,
                  'has_cheap' => $inStock()->whereRaw(Product::LIST_PRICE_SQL . ' <= ?', [self::CHEAP_LIMIT])->exists(),
                  'has_saving' => count($this->savings->productIds()) > 0,
            ];
      }
}