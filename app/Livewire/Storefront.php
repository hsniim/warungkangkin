<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use App\Services\OrderService;
use App\Services\PickupSlotService;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Url;
use Livewire\Component;

class Storefront extends Component
{
      #[Url(except: '')]
      public string $search = '';

      #[Url(except: '')]
      public string $category = '';

      public function selectCategory(string $slug): void
      {
            $this->category = ($this->category === $slug) ? '' : $slug;
      }

      public function render(PickupSlotService $slotService, OrderService $orderService)
      {
            $orderService->cancelExpiredOrdersIfNeeded();

            $categories = collect(
                  Cache::remember('active_categories', 3600, function () {
                        return Category::where('is_active', true)
                              ->orderBy('sort_order')
                              ->get(['id', 'name', 'slug', 'icon'])
                              ->toArray();
                  })
            )->map(fn(array $cat) => (object) $cat);

            $products = Product::with(['category', 'units'])
                  ->withAvg('reviews', 'rating')
                  ->withCount('reviews')
                  ->where('is_active', true)
                  ->when($this->category !== '', function ($query) {
                        $query->whereHas('category', fn($q) => $q->where('slug', $this->category));
                  })
                  ->when(trim($this->search) !== '', function ($query) {
                        $keyword = '%' . trim($this->search) . '%';
                        $query->where('name', 'like', $keyword);
                  })
                  ->orderByRaw('stock_qty > 0 DESC')
                  ->orderBy('name')
                  ->get();

            return view('livewire.storefront', [
                  'categories' => $categories,
                  'products' => $products,
                  'slotInfo' => $slotService->getAvailableSlots(),
            ]);
      }
}