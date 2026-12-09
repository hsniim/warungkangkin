<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class OrderService
{
      public function __construct(
            private CartService $cartService
      ) {}

      /**
       * Memproses keranjang menjadi pesanan pickup dengan penguncian stok (Pessimistic Locking).
       */
      public function createPickupOrder(array $data): Order
      {
            $cart = $this->cartService->getCart();

            if (empty($cart['items'])) {
                  throw new RuntimeException('Keranjang belanja masih kosong.');
            }

            // Hitung total kebutuhan base_unit per produk (antisipasi 1 produk dibeli dalam 2 satuan berbeda)
            $neededPerProduct = [];
            foreach ($cart['items'] as $item) {
                  $pid = $item['product_id'];
                  $neededPerProduct[$pid] = ($neededPerProduct[$pid] ?? 0) + ($item['conversion_qty'] * $item['qty']);
            }

            // Urutkan ID produk secara ascending sebelum lockForUpdate untuk mencegah database deadlock
            $productIds = array_keys($neededPerProduct);
            sort($productIds);

            return DB::transaction(function () use ($data, $cart, $neededPerProduct, $productIds) {
                  $lockedProducts = Product::whereIn('id', $productIds)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                  // Validasi ketersediaan stok terkini setelah baris dikunci
                  foreach ($neededPerProduct as $productId => $totalBaseNeeded) {
                        $product = $lockedProducts->get($productId);

                        if (! $product || ! $product->is_active) {
                              throw new RuntimeException('Salah satu produk sudah tidak tersedia.');
                        }

                        if ($product->stock_qty < $totalBaseNeeded) {
                              throw new RuntimeException(
                                    "Stok {$product->name} baru saja berkurang (Sisa: {$product->formatted_stock}). Silakan sesuaikan keranjang."
                              );
                        }
                  }

                  // Potong stok fisik di MariaDB
                  foreach ($neededPerProduct as $productId => $totalBaseNeeded) {
                        $lockedProducts->get($productId)->decrement('stock_qty', $totalBaseNeeded);
                  }

                  $isCod = $data['payment_method'] === 'cod';
                  $normalizedPhone = $this->normalizePhone($data['customer_phone']);

                  // Buat header pesanan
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

                  // Simpan snapshot item pesanan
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
                  }

                  // Simpan nomor WA terakhir di session agar pelanggan mudah melacak pesanannya
                  session(['last_customer_phone' => $normalizedPhone]);

                  // Kosongkan keranjang di Redis
                  $this->cartService->clear();

                  return $order;
            });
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