<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

/**
 * Sumber data "Beli Lagi" di Beranda.
 * - Pengguna login: dari item pesanan miliknya yang sudah selesai.
 * - Tamu: dari cookie terenkripsi `wk_recent` berisi ID satuan produk (tanpa data pribadi).
 */
class RecentPurchaseService
{
      public const COOKIE = 'wk_recent';
      private const COOKIE_MINUTES = 60 * 24 * 90;
      private const COOKIE_MAX = 12;
      public const SHOW_LIMIT = 8;

      /** Catat satuan produk dari pesanan yang baru dibuat (terbaru di depan, tanpa duplikat). */
      public function remember(Order $order): void
      {
            $new = $order->items()->whereNotNull('product_unit_id')->pluck('product_unit_id')->map(fn($id) => (int) $id)->all();
            $ids = array_slice(array_values(array_unique(array_merge($new, $this->cookieIds()))), 0, self::COOKIE_MAX);

            if ($ids === []) {
                  return;
            }

            Cookie::queue(Cookie::make(
                  self::COOKIE,
                  json_encode($ids),
                  self::COOKIE_MINUTES,
                  '/',
                  null,
                  (bool) (config('session.secure') ?? request()->isSecure()),
                  true,
                  false,
                  'lax'
            ));
      }

      /** @return array<int, int> */
      public function cookieIds(): array
      {
            $raw = request()->cookie(self::COOKIE);
            $list = is_string($raw) ? json_decode($raw, true) : null;

            if (! is_array($list)) {
                  return [];
            }

            return array_slice(array_values(array_unique(array_filter(
                  array_map(fn($v) => is_int($v) || (is_string($v) && ctype_digit($v)) ? (int) $v : 0, $list),
                  fn($v) => $v > 0
            ))), 0, self::COOKIE_MAX);
      }

      /**
       * Satuan produk aktif untuk dibeli lagi, terbaru dulu, satu per produk.
       *
       * @return Collection<int, ProductUnit> (relasi product + category dimuat)
       */
      public function units(): Collection
      {
            $user = Auth::user();
            $ids = [];

            if ($user && ! $user->isAdmin()) {
                  $ids = OrderItem::query()
                        ->whereNotNull('product_unit_id')
                        ->whereHas('order', fn($q) => $q->where('user_id', $user->id)->where('order_status', 'completed'))
                        ->latest('id')
                        ->limit(40)
                        ->pluck('product_unit_id')
                        ->map(fn($id) => (int) $id)
                        ->unique()
                        ->values()
                        ->all();
            } elseif (! $user) {
                  $ids = $this->cookieIds();
            }

            if ($ids === []) {
                  return collect();
            }

            $units = ProductUnit::query()
                  ->whereIn('id', $ids)
                  ->whereHas('product', fn($q) => $q->where('is_active', true)->where('stock_qty', '>', 0))
                  ->with(['product.category'])
                  ->get()
                  ->keyBy('id');

            return collect($ids)
                  ->map(fn($id) => $units->get($id))
                  ->filter()
                  ->unique('product_id')
                  ->take(self::SHOW_LIMIT)
                  ->values();
      }
}