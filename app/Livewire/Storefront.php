<?php

namespace App\Livewire;

use App\Services\BannerService;
use App\Services\CartService;
use App\Services\HomeHighlightService;
use App\Services\OrderService;
use App\Services\PickupSlotService;
use App\Services\RecentPurchaseService;
use Livewire\Component;

/**
 * Beranda: ringkas dan cepat. Katalog lengkap dan filter ada di halaman /produk (Catalog).
 */
class Storefront extends Component
{
      public function mount(): void
      {
            // Tautan lama (/?search=...&category=...) diteruskan ke halaman Produk
            $search = request()->query('search');
            $category = request()->query('category');

            if (is_string($search) || is_string($category)) {
                  $this->redirect(route('products.index', array_filter([
                        'q' => is_string($search) ? mb_substr(trim($search), 0, 80) : null,
                        'kategori' => is_string($category) ? $category : null,
                  ])), navigate: true);
            }
      }

      /** Masukkan semua barang "Beli Lagi" ke keranjang; stok dan harga dicek ulang per satuan oleh CartService. */
      public function addAllRecent(CartService $cart, RecentPurchaseService $recent): void
      {
            $added = 0;
            $skipped = 0;

            foreach ($recent->units() as $unit) {
                  $result = $cart->add($unit->id, 1);
                  $result['success'] ? $added++ : $skipped++;
            }

            if ($added === 0) {
                  $this->dispatch('toast', message: 'Stok barang ini sedang habis.', type: 'error');
                  return;
            }

            $message = "{$added} barang masuk keranjang";
            if ($skipped > 0) {
                  $message .= ", {$skipped} dilewati karena stok habis";
            }

            $this->dispatch('cart-updated', totalItems: $cart->getCart()['total_items']);
            $this->dispatch('toast', message: $message . '.', type: 'success');
      }

      public function render(PickupSlotService $slotService, OrderService $orderService, HomeHighlightService $highlights, RecentPurchaseService $recent, BannerService $banners)
      {
            $orderService->cancelExpiredOrdersIfNeeded();

            return view('livewire.storefront', [
                  'recentUnits' => $recent->units(),
                  'banners' => $banners->active(),
                  'home' => $highlights->get(),
                  'popularSearches' => (array) config('warung.popular_searches', []),
                  'slotInfo' => $slotService->getAvailableSlots(),
            ]);
      }
}