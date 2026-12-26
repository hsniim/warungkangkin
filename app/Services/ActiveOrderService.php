<?php

namespace App\Services;

use App\Models\Order;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;

/**
 * Pesanan yang masih berjalan milik pengunjung ini (untuk badge navigasi dan halaman Akun).
 * Dikenali lewat akun login, atau lewat perangkat: sesi + cookie terenkripsi berisi kode pesanan.
 * Cookie tidak memuat data pribadi dan tidak bisa dipalsukan karena dienkripsi oleh Laravel.
 */
class ActiveOrderService
{
      public const ACTIVE_STATUSES = ['pending', 'confirmed', 'packing', 'ready_for_pickup'];
      public const COOKIE = 'wk_orders';
      private const COOKIE_MINUTES = 60 * 24 * 30;
      private const COOKIE_MAX_CODES = 5;
      private const MEMO = 'active_orders_memo';

      /** Kode pesanan yang diizinkan untuk perangkat ini (sesi + cookie). */
      public function deviceCodes(): array
      {
            return array_values(array_unique(array_merge(
                  $this->sanitize((array) session('allowed_order_codes', [])),
                  $this->cookieCodes()
            )));
      }

      /** Catat pesanan ke sesi dan cookie perangkat. */
      public function remember(string $orderCode): void
      {
            $allowed = (array) session('allowed_order_codes', []);
            if (! in_array($orderCode, $allowed, true)) {
                  $allowed[] = $orderCode;
                  session(['allowed_order_codes' => array_slice($allowed, -30)]);
            }

            $this->queueCookie(array_merge([$orderCode], $this->cookieCodes()));
            request()->attributes->remove(self::MEMO);
      }

      /** @return Collection<int, Order> pesanan aktif, terbaru dulu (maks 10) */
      public function activeOrders(): Collection
      {
            $request = request();
            if ($request->attributes->has(self::MEMO)) {
                  return $request->attributes->get(self::MEMO);
            }

            $user = Auth::user();
            $codes = $this->deviceCodes();
            $orders = collect();

            if ($user?->isAdmin()) {
                  // Admin tidak memakai badge pesanan pelanggan
            } elseif ($user || $codes !== []) {
                  $orders = Order::query()
                        ->select(['id', 'order_code', 'access_token', 'order_status', 'payment_status', 'payment_method', 'total_amount', 'pickup_time_slot', 'created_at'])
                        ->whereIn('order_status', self::ACTIVE_STATUSES)
                        ->where(fn($q) => $this->ownedBy($q, $user, $codes))
                        ->latest('id')
                        ->limit(10)
                        ->get();
            }

            // Bersihkan cookie dari pesanan yang sudah selesai/batal agar tidak menumpuk
            if (! $user && $codes !== []) {
                  $activeCodes = $orders->pluck('order_code')->all();
                  if (array_diff($this->cookieCodes(), $activeCodes) !== []) {
                        $this->queueCookie($activeCodes);
                  }
            }

            $request->attributes->set(self::MEMO, $orders);

            return $orders;
      }

      /** Batasi kueri pesanan ke milik akun ini dan/atau perangkat ini (dipakai juga oleh pemberitahuan). */
      public function ownedBy($query, $user, array $codes): void
      {
            if ($user) {
                  $query->orWhere('user_id', $user->id);
                  // Pesanan lama berdasarkan nomor hanya ditautkan bila nomor akun sudah terbukti milik pemilik akun
                  if ($user->phone && $user->phone_verified_at !== null) {
                        $query->orWhereIn('customer_phone', PhoneNormalizer::variants(PhoneNormalizer::toLocal($user->phone)));
                  }
            }
            if ($codes !== []) {
                  $query->orWhereIn('order_code', $codes);
            }
      }

      public function count(): int
      {
            return $this->activeOrders()->count();
      }

      /** @return array{total:int, unpaid:int, processing:int, ready:int} */
      public function summary(): array
      {
            $orders = $this->activeOrders();
            $unpaid = $orders->filter(fn(Order $o) => $this->isUnpaid($o))->count();
            $ready = $orders->where('order_status', 'ready_for_pickup')->count();

            return [
                  'total' => $orders->count(),
                  'unpaid' => $unpaid,
                  'processing' => $orders->count() - $unpaid - $ready,
                  'ready' => $ready,
            ];
      }

      /** @return array{0:string,1:string} label dan kelas warna */
      public function label(Order $order): array
      {
            if ($order->order_status === 'ready_for_pickup') {
                  return ['Siap diambil', 'bg-primary text-primary-content'];
            }
            if ($this->isUnpaid($order)) {
                  return ['Menunggu bayar', 'bg-warning/20 text-warning-content'];
            }
            if ($order->order_status === 'pending') {
                  return ['Menunggu konfirmasi', 'bg-info/12 text-info'];
            }
            if ($order->order_status === 'packing') {
                  return ['Dikemas', 'bg-info/12 text-info'];
            }

            return ['Diterima', 'bg-accent/12 text-primary'];
      }

      private function isUnpaid(Order $order): bool
      {
            return $order->order_status === 'pending' && $order->payment_status === 'unpaid';
      }

      /** @return array<int, string> */
      private function cookieCodes(): array
      {
            $raw = request()->cookie(self::COOKIE);
            if (! is_string($raw) || $raw === '') {
                  return [];
            }

            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $this->sanitize($decoded) : [];
      }

      /** @return array<int, string> */
      private function sanitize(array $codes): array
      {
            return array_values(array_filter($codes, fn($c) => is_string($c) && preg_match('/^[A-Za-z0-9\-]{4,40}$/', $c) === 1));
      }

      private function queueCookie(array $codes): void
      {
            $codes = array_slice(array_values(array_unique($this->sanitize($codes))), 0, self::COOKIE_MAX_CODES);

            if ($codes === []) {
                  Cookie::queue(Cookie::forget(self::COOKIE));
                  return;
            }

            Cookie::queue(Cookie::make(
                  self::COOKIE,
                  json_encode($codes),
                  self::COOKIE_MINUTES,
                  '/',
                  null,
                  (bool) (config('session.secure') ?? request()->isSecure()),
                  true,
                  false,
                  'lax'
            ));
      }
}