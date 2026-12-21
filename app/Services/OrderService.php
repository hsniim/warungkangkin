<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RuntimeException;

class OrderService
{
      public function __construct(
            private CartService $cartService
      ) {}

      public function createPickupOrder(array $data, string $mode = 'cart', ?string $idempotencyKey = null): Order
      {
            // 1. Idempotency Guard: mencegah pesanan ganda jika pembeli tap 2x saat sinyal lambat
            if ($idempotencyKey) {
                  $existingCode = Cache::get("checkout_done_{$idempotencyKey}");
                  if ($existingCode) {
                        $existingOrder = Order::where('order_code', $existingCode)->first();
                        if ($existingOrder) {
                              return $existingOrder;
                        }
                  }
            }

            // 2. Rate Limit per IP (maks 5 pesanan dalam 10 menit untuk cegah spam bot)
            $ipKey = 'checkout_ip_' . request()->ip();
            if (RateLimiter::tooManyAttempts($ipKey, 5)) {
                  $seconds = RateLimiter::availableIn($ipKey);
                  throw new RuntimeException("Terlalu banyak percobaan pesanan. Silakan tunggu {$seconds} detik lagi.");
            }

            // 3. Validasi ketat format nomor WhatsApp Indonesia
            $normalizedPhone = $this->normalizePhone($data['customer_phone']);
            if (! preg_match('/^08[0-9]{8,12}$/', $normalizedPhone)) {
                  throw new RuntimeException('Format nomor WhatsApp tidak valid. Gunakan nomor aktif diawali 08 atau +628 (10–14 digit).');
            }

            // 4. Pembatasan jumlah nota aktif per nomor WA (2 untuk nomor baru, 3 untuk pelanggan lama)
            $activeOrdersCount = Order::where('customer_phone', $normalizedPhone)
                  ->whereIn('order_status', ['pending', 'confirmed', 'packing', 'ready_for_pickup'])
                  ->count();

            $hasCompletedBefore = Order::where('customer_phone', $normalizedPhone)
                  ->where('order_status', 'completed')
                  ->exists();

            $maxActiveAllowed = $hasCompletedBefore ? 3 : 2;

            // Nomor yang belum terverifikasi (saat gateway WA aktif) dibatasi jumlah pesanan aktifnya
            $gateway = app(\App\Services\WhatsAppGatewayService::class);
            if ($gateway->isAvailable() && ! app(\App\Services\ReverseOtpService::class)->isPhoneTrusted($normalizedPhone)) {
                  $maxActiveAllowed = min($maxActiveAllowed, max(1, (int) config('whatsapp.unverified_max_active_orders', 1)));
                  if ($activeOrdersCount >= $maxActiveAllowed) {
                        throw new RuntimeException('Nomor ini sudah punya pesanan aktif. Verifikasi nomor WhatsApp untuk memesan lebih dari satu, atau selesaikan pesanan sebelumnya.');
                  }
            }
            if ($activeOrdersCount >= $maxActiveAllowed) {
                  throw new RuntimeException(
                        "Nomor WhatsApp ini masih memiliki {$activeOrdersCount} pesanan aktif yang belum diambil. Selesaikan pesanan sebelumnya terlebih dahulu."
                  );
            }

            $isExpress = $mode === 'express';
            $cart = $isExpress
                  ? $this->cartService->getExpressCart()
                  : $this->cartService->getCart();

            if (empty($cart['items'])) {
                  throw new RuntimeException('Daftar belanja masih kosong atau stok baru saja habis.');
            }

            // 5. Cek batas maksimal pembayaran COD
            $setting = StoreSetting::current();
            $maxCod = (float) $setting->max_cod_amount;
            if ($data['payment_method'] === 'cod' && $this->isCodBlockedByNoShow($normalizedPhone)) {
                  throw new RuntimeException('Bayar di warung sementara tidak tersedia untuk nomor ini karena pesanan sebelumnya tidak diambil. Silakan pilih QRIS atau Transfer Bank.');
            }
            if ($data['payment_method'] === 'cod' && $maxCod > 0 && $cart['total_amount'] > $maxCod) {
                  $formattedMax = number_format($maxCod, 0, ',', '.');
                  throw new RuntimeException(
                        "Total belanja melebihi batas bayar di tempat (maksimal Rp {$formattedMax}). Silakan pilih pembayaran QRIS atau Transfer Bank."
                  );
            }

            $neededPerProduct = [];
            foreach ($cart['items'] as $item) {
                  $pid = $item['product_id'];
                  $neededPerProduct[$pid] = ($neededPerProduct[$pid] ?? 0) + ($item['conversion_qty'] * $item['qty']);
            }

            $productIds = array_keys($neededPerProduct);
            sort($productIds);

            $executeTransaction = function () use ($data, $cart, $neededPerProduct, $productIds, $isExpress, $normalizedPhone, $ipKey, $idempotencyKey) {
                  if ($idempotencyKey) {
                        $existingCode = Cache::get("checkout_done_{$idempotencyKey}");
                        if ($existingCode && ($found = Order::where('order_code', $existingCode)->first())) {
                              return $found;
                        }
                  }

                  $order = DB::transaction(function () use ($data, $cart, $neededPerProduct, $productIds, $isExpress, $normalizedPhone) {
                        $lockedProducts = Product::whereIn('id', $productIds)
                              ->orderBy('id')
                              ->lockForUpdate()
                              ->get()
                              ->keyBy('id');

                        foreach ($neededPerProduct as $productId => $totalBaseNeeded) {
                              $product = $lockedProducts->get($productId);

                              if (! $product || ! $product->is_active) {
                                    throw new RuntimeException('Salah satu produk sudah tidak tersedia.');
                              }

                              if ($product->stock_qty < $totalBaseNeeded) {
                                    throw new RuntimeException(
                                          "Stok {$product->name} baru saja berkurang (Sisa: {$product->formatted_stock}). Silakan sesuaikan jumlah."
                                    );
                              }
                        }

                        $isCod = $data['payment_method'] === 'cod';

                        $order = Order::create([
                              'order_code' => $this->generateOrderCode(),
                              'user_id' => Auth::id(),
                              'customer_name' => trim($data['customer_name']),
                              'customer_phone' => $normalizedPhone,
                              'pickup_time_slot' => $data['pickup_time_slot'],
                              'total_amount' => $cart['total_amount'],
                              'payment_method' => $data['payment_method'],
                              'payment_status' => 'unpaid',
                              'order_status' => $isCod ? 'confirmed' : 'pending',
                              'notes' => ! empty($data['notes']) ? trim($data['notes']) : null,
                              'expires_at' => $isCod ? null : now()->addMinutes(30),
                        ]);

                        foreach ($neededPerProduct as $productId => $totalBaseNeeded) {
                              $product = $lockedProducts->get($productId);
                              $product->decrement('stock_qty', $totalBaseNeeded);
                              $product->refresh();
                              $product->recordStockLog('order', -$totalBaseNeeded, $order->order_code, "Pesanan {$order->customer_name}");
                        }

                        foreach ($cart['items'] as $item) {
                              $order->items()->create([
                                    'product_id' => $item['product_id'],
                                    'product_unit_id' => $item['unit_id'],
                                    'product_name_snapshot' => $item['product_name'],
                                    'unit_name_snapshot' => $item['unit_name'],
                                    'conversion_qty_snapshot' => $item['conversion_qty'],
                                    'qty' => $item['qty'],
                                    'unit_price' => $item['price'],
                                    'subtotal' => $item['subtotal'],
                              ]);

                              Product::where('id', $item['product_id'])->increment('sold_count', $item['qty']);
                        }

                        session(['last_customer_phone' => $normalizedPhone]);

                        if ($isExpress) {
                              $this->cartService->clearExpress();
                        } else {
                              $this->cartService->clear();
                        }

                        return $order;
                  });

                  RateLimiter::hit($ipKey, 600);

                  if ($idempotencyKey) {
                        Cache::put("checkout_done_{$idempotencyKey}", $order->order_code, 600);
                  }

                  return $order;
            };

            if ($idempotencyKey) {
                  return Cache::lock("checkout_lock_{$idempotencyKey}", 15)->block(10, $executeTransaction);
            }

            return $executeTransaction();
      }

      /**
       * Membatalkan pesanan non-tunai yang lewat 30 menit dan mengembalikan stok + log mutasi.
       */
      public function cancelExpiredOrders(?int $onlyOrderId = null): int
      {
            $expiredIds = Order::where('order_status', 'pending')
                  ->where('payment_status', 'unpaid')
                  ->whereNotNull('expires_at')
                  ->where('expires_at', '<', now())
                  ->when($onlyOrderId, fn($q) => $q->where('id', $onlyOrderId))
                  ->pluck('id');

            $count = 0;

            foreach ($expiredIds as $orderId) {
                  DB::transaction(function () use ($orderId, &$count) {
                        $order = Order::with('items')->lockForUpdate()->find($orderId);

                        if (! $order || $order->order_status !== 'pending' || $order->payment_status !== 'unpaid') {
                              return;
                        }

                        foreach ($order->items as $item) {
                              if ($item->product_id) {
                                    $restoreQty = $item->conversion_qty_snapshot * $item->qty;
                                    $product = Product::lockForUpdate()->find($item->product_id);
                                    if ($product) {
                                          $product->increment('stock_qty', $restoreQty);
                                          if ($product->sold_count >= $item->qty) {
                                                $product->decrement('sold_count', $item->qty);
                                          }
                                          $product->refresh();
                                          $product->recordStockLog('cancel_restore', $restoreQty, $order->order_code, 'Batal otomatis (lewat 30 menit)');
                                    }
                              }
                        }

                        $order->update([
                              'order_status' => 'cancelled',
                              'payment_status' => 'cancelled',
                        ]);

                        $count++;
                  });
            }

            return $count;
      }

      /**
       * Penjaga cadangan berbasis cache (per 2 menit) jika cronjob sedang berhenti.
       */
      public function cancelExpiredOrdersIfNeeded(): void
      {
            if (Cache::add('expired_orders_throttle', true, 120)) {
                  $this->cancelExpiredOrders();
            }
      }

      /**
       * COD dinonaktifkan sementara untuk nomor yang sudah beberapa kali tidak mengambil pesanan COD
       * (berlaku juga untuk tamu: dihitung per nomor, bukan per akun).
       */
      public function isCodBlockedByNoShow(string $normalizedPhone): bool
      {
            $limit = (int) config('warung.noshow_strike_limit', 2);
            if ($limit <= 0 || $normalizedPhone === '') {
                  return false;
            }

            return Order::where('customer_phone', $normalizedPhone)
                  ->where('cancellation_reason', 'cod_no_show')
                  ->where('updated_at', '>=', now()->subDays((int) config('warung.noshow_window_days', 60)))
                  ->count() >= $limit;
      }

      public function normalizePhone(string $phone): string
      {
            $digits = preg_replace('/\D+/', '', $phone);

            if (str_starts_with($digits, '62')) {
                  return '0' . substr($digits, 2);
            }

            return $digits;
      }

      private function generateOrderCode(): string
      {
            do {
                  $code = 'WK-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
            } while (Order::where('order_code', $code)->exists());

            return $code;
      }
}