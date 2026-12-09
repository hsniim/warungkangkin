<?php

namespace App\Services;

use App\Models\ProductUnit;

class CartService
{
      // Kunci penyimpanan array keranjang di Redis Session: [product_unit_id => qty]
      private const SESSION_KEY = 'warungkangkin_cart';

      /**
       * Mengambil isi keranjang lengkap dengan harga & stok terbaru dari MariaDB.
       */
      public function getCart(): array
      {
            $rawCart = session(self::SESSION_KEY, []);

            if (empty($rawCart)) {
                  return [
                        'items' => [],
                        'total_items' => 0,
                        'total_amount' => 0,
                  ];
            }

            // Ambil data satuan & produk sekaligus (Eager Loading) agar tidak terjadi N+1 Query
            $units = ProductUnit::with('product')
                  ->whereIn('id', array_keys($rawCart))
                  ->get()
                  ->keyBy('id');

            $items = [];
            $totalItems = 0;
            $totalAmount = 0;
            $cleanedCart = [];

            foreach ($rawCart as $unitId => $qty) {
                  $unit = $units->get($unitId);

                  // Lewati jika produk dihapus atau dinonaktifkan admin
                  if (! $unit || ! $unit->product || ! $unit->product->is_active || $qty < 1) {
                        continue;
                  }

                  $cleanedCart[$unitId] = $qty;
                  $subtotal = (float) $unit->price * $qty;
                  $totalItems += $qty;
                  $totalAmount += $subtotal;

                  $items[] = [
                        'unit_id' => $unit->id,
                        'product_id' => $unit->product_id,
                        'product_name' => $unit->product->name,
                        'unit_name' => $unit->unit_name,
                        'conversion_qty' => $unit->conversion_qty,
                        'price' => (float) $unit->price,
                        'qty' => $qty,
                        'subtotal' => $subtotal,
                  ];
            }

            if ($cleanedCart !== $rawCart) {
                  session([self::SESSION_KEY => $cleanedCart]);
            }

            return [
                  'items' => $items,
                  'total_items' => $totalItems,
                  'total_amount' => $totalAmount,
            ];
      }

      /**
       * Menambah item ke keranjang dengan validasi gabungan stok lintas satuan.
       */
      public function add(int $unitId, int $qtyToAdd = 1): array
      {
            $unit = ProductUnit::with('product')->find($unitId);

            if (! $unit || ! $unit->product || ! $unit->product->is_active) {
                  return ['success' => false, 'message' => 'Produk tidak tersedia.'];
            }

            $cart = session(self::SESSION_KEY, []);
            $cart[$unitId] = ($cart[$unitId] ?? 0) + $qtyToAdd;

            if (! $this->isProductStockSufficient($unit->product_id, $unit->product->stock_qty, $cart)) {
                  return [
                        'success' => false,
                        'message' => "Stok {$unit->product->name} tidak cukup (Sisa: {$unit->product->formatted_stock}).",
                  ];
            }

            session([self::SESSION_KEY => $cart]);

            return [
                  'success' => true,
                  'message' => "{$unit->product->name} ({$unit->unit_name}) masuk keranjang.",
            ];
      }

      /**
       * Mengubah jumlah spesifik satu item di keranjang.
       */
      public function updateQty(int $unitId, int $newQty): array
      {
            $cart = session(self::SESSION_KEY, []);

            if ($newQty <= 0) {
                  unset($cart[$unitId]);
                  session([self::SESSION_KEY => $cart]);

                  return ['success' => true, 'message' => 'Item dihapus dari keranjang.'];
            }

            $unit = ProductUnit::with('product')->find($unitId);

            if (! $unit || ! $unit->product) {
                  return ['success' => false, 'message' => 'Produk tidak ditemukan.'];
            }

            $cart[$unitId] = $newQty;

            if (! $this->isProductStockSufficient($unit->product_id, $unit->product->stock_qty, $cart)) {
                  return [
                        'success' => false,
                        'message' => "Batas stok {$unit->product->name} tercapai ({$unit->product->formatted_stock}).",
                  ];
            }

            session([self::SESSION_KEY => $cart]);

            return ['success' => true, 'message' => 'Jumlah diperbarui.'];
      }

      public function remove(int $unitId): void
      {
            $cart = session(self::SESSION_KEY, []);
            unset($cart[$unitId]);
            session([self::SESSION_KEY => $cart]);
      }

      public function clear(): void
      {
            session()->forget(self::SESSION_KEY);
      }

      /**
       * Menghitung total kebutuhan satuan terkecil (base_unit) dari semua variasi satuan produk yang sama.
       * Contoh: 1 Dus (40 bks) + 5 Bungkus = 45 bungkus <= stok tersedia.
       */
      private function isProductStockSufficient(int $productId, int $availableStock, array $proposedCart): bool
      {
            $productUnits = ProductUnit::where('product_id', $productId)->get()->keyBy('id');
            $totalBaseNeeded = 0;

            foreach ($proposedCart as $uId => $qty) {
                  if ($productUnits->has($uId)) {
                        $totalBaseNeeded += $productUnits->get($uId)->conversion_qty * $qty;
                  }
            }

            return $totalBaseNeeded <= $availableStock;
      }
}