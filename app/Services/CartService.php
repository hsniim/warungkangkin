<?php

namespace App\Services;

use App\Models\ProductUnit;

class CartService
{
      private const SESSION_KEY = 'warungkangkin_cart';

      /**
       * Ambil struktur keranjang lengkap dengan kalkulasi harga & stok terbaru dari DB.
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
                        'base_unit' => $unit->product->base_unit,
                        'stock_qty' => $unit->product->stock_qty,
                        'price' => (float) $unit->price,
                        'qty' => $qty,
                        'subtotal' => $subtotal,
                  ];
            }

            // Sinkronkan kembali jika ada item tidak aktif yang terhapus otomatis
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
       * Tambah item ke keranjang dengan pengecekan akumulasi base_unit per produk.
       */
      public function add(int $unitId, int $qtyToAdd = 1): array
      {
            $unit = ProductUnit::with('product')->find($unitId);

            if (! $unit || ! $unit->product || ! $unit->product->is_active) {
                  return ['success' => false, 'message' => 'Produk tidak tersedia.'];
            }

            $cart = session(self::SESSION_KEY, []);
            $newQtyForThisUnit = ($cart[$unitId] ?? 0) + $qtyToAdd;
            $cart[$unitId] = $newQtyForThisUnit;

            if (! $this->isProductStockSufficient($unit->product_id, $unit->product->stock_qty, $cart)) {
                  return [
                        'success' => false,
                        'message' => "Stok {$unit->product->name} tidak mencukupi (Sisa: {$unit->product->formatted_stock}).",
                  ];
            }

            session([self::SESSION_KEY => $cart]);

            return [
                  'success' => true,
                  'message' => "{$unit->product->name} ({$unit->unit_name}) masuk keranjang.",
            ];
      }

      /**
       * Ubah jumlah spesifik satu unit di keranjang.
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
       * Hitung gabungan pemakaian base_unit seluruh variasi satuan dari 1 produk.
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