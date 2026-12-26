<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use App\Services\PickupSlotService;
use App\Services\ProductSavingsService;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Semua Produk')]
class Catalog extends Component
{
      private const BATCH = 18;
      private const MAX_LIMIT = 180;
      private const SORTS = ['terlaris', 'termurah', 'termahal', 'terbaru'];

      #[Url(as: 'q', except: '')]
      public string $search = '';

      #[Url(as: 'kategori', except: '')]
      public string $category = '';

      #[Url(as: 'urut', except: '')]
      public string $sort = '';

      #[Url(as: 'harga_maks', except: '')]
      public string $maxPrice = '';

      #[Url(as: 'hemat', except: '')]
      public string $saving = '';

      #[Url(as: 'stok', except: '')]
      public string $stock = '';

      public int $limit = self::BATCH;

      public function mount(): void
      {
            // Rapikan nilai dari URL yang dibagikan/diketik manual
            $this->search = mb_substr(trim($this->search), 0, 80);
            $this->category = preg_match('/^[a-z0-9-]{1,80}$/', $this->category) ? $this->category : '';
            $this->sort = in_array($this->sort, self::SORTS, true) ? $this->sort : '';
            $this->maxPrice = ctype_digit($this->maxPrice) && (int) $this->maxPrice > 0 ? (string) min((int) $this->maxPrice, 100000000) : '';
            $this->saving = $this->saving === '1' ? '1' : '';
            $this->stock = $this->stock === 'tersedia' ? 'tersedia' : '';
      }

      public function updated(string $name): void
      {
            if (in_array($name, ['search', 'category', 'sort', 'maxPrice', 'saving', 'stock'], true)) {
                  $this->limit = self::BATCH;
            }
      }

      public function selectCategory(string $slug): void
      {
            $this->category = ($this->category === $slug) ? '' : $slug;
            $this->limit = self::BATCH;
      }

      public function toggleSaving(): void
      {
            $this->saving = $this->saving === '1' ? '' : '1';
            $this->limit = self::BATCH;
      }

      public function toggleStock(): void
      {
            $this->stock = $this->stock === 'tersedia' ? '' : 'tersedia';
            $this->limit = self::BATCH;
      }

      public function toggleCheap(): void
      {
            $this->maxPrice = $this->maxPrice === '5000' ? '' : '5000';
            $this->limit = self::BATCH;
      }

      public function useTerm(string $term): void
      {
            $this->search = mb_substr(trim($term), 0, 80);
            $this->limit = self::BATCH;
      }

      public function resetFilters(): void
      {
            $this->reset(['search', 'category', 'sort', 'maxPrice', 'saving', 'stock']);
            $this->limit = self::BATCH;
      }

      public function loadMore(): void
      {
            $this->limit = min($this->limit + self::BATCH, self::MAX_LIMIT);
      }

      public function render(ProductSavingsService $savings, PickupSlotService $slots)
      {
            $query = Product::query()
                  ->select([
                        'products.id',
                        'products.category_id',
                        'products.name',
                        'products.slug',
                        'products.image_path',
                        'products.base_unit',
                        'products.stock_qty',
                        'products.sold_count',
                        'products.rating_avg',
                        'products.reviews_count',
                  ])
                  ->selectRaw(Product::LIST_PRICE_SQL . ' as list_price')
                  ->where('products.is_active', true)
                  ->with(['category:id,name,icon', 'units'])
                  ->when($this->category !== '', fn($q) => $q->whereHas('category', fn($c) => $c->where('slug', $this->category)))
                  ->when(trim($this->search) !== '', fn($q) => $q->matchingSearch($this->search))
                  ->when($this->maxPrice !== '', fn($q) => $q->whereRaw(Product::LIST_PRICE_SQL . ' <= ?', [(int) $this->maxPrice]))
                  ->when($this->saving === '1', fn($q) => $q->whereIn('products.id', $savings->productIds()))
                  ->when($this->stock === 'tersedia', fn($q) => $q->where('products.stock_qty', '>', 0))
                  ->orderByRaw('products.stock_qty > 0 DESC');

            match ($this->sort) {
                  'terlaris' => $query->orderByDesc('products.sold_count')->orderBy('products.name'),
                  'termurah' => $query->orderByRaw(Product::LIST_PRICE_SQL . ' ASC')->orderBy('products.name'),
                  'termahal' => $query->orderByRaw(Product::LIST_PRICE_SQL . ' DESC')->orderBy('products.name'),
                  'terbaru' => $query->orderByDesc('products.id'),
                  default => $query->orderBy('products.name'),
            };

            // Ambil satu baris lebih untuk tahu masih ada halaman berikutnya tanpa query COUNT
            $rows = $query->limit($this->limit + 1)->get();

            return view('livewire.catalog', [
                  'slotInfo' => $slots->getAvailableSlots(),
                  'products' => $rows->take($this->limit),
                  'hasMore' => $rows->count() > $this->limit,
                  'categories' => Category::activeList(),
                  'hasFilters' => trim($this->search) !== '' || $this->category !== '' || $this->sort !== ''
                        || $this->maxPrice !== '' || $this->saving !== '' || $this->stock !== '',
                  'popularSearches' => (array) config('warung.popular_searches', []),
            ]);
      }
}