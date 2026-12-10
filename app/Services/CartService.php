<?php

namespace App\Services;

use App\Models\Order;
use App\Models\ProductUnit;

class CartService
{
      private const SESSION_KEY = 'warungkangkin_cart';
      private const EXPRESS_KEY = 'warungkangkin_express';

      public function getCart(): array
      {
            return $this->hydrateCart(session(self::SESSION_KEY, []), self::SESSION_KEY);
      }

      public function getExpressCart(): array
      {
            return $this->hydrateCart(session(self::EXPRESS_KEY, []), self::EXPRESS_KEY);
      }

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
       * Menyimpan 1 produk ke sesi Express Checkout (Beli Langsung) tanpa mengganggu keranjang utama.
       */
      public function setExpressItem(int $unitId, int $qty = 1): array
      {
            if ($qty < 1) {
                  return ['success' => false, 'message' => 'Jumlah minimal 1.'];
            }

            $unit = ProductUnit::with('product')->find($unitId);

            if (! $unit || ! $unit->product || ! $unit->product->is_active) {
                  return ['success' => false, 'message' => 'Produk tidak tersedia.'];
            }

            $proposed = [$unitId => $qty];

            if (! $this->isProductStockSufficient($unit->product_id, $unit->product->stock_qty, $proposed)) {
                  return [
                        'success' => false,
                        'message' => "Stok {$unit->product->name} tidak cukup (Sisa: {$unit->product->formatted_stock}).",
                  ];
            }

            session([self::EXPRESS_KEY => $proposed]);

            return ['success' => true, 'message' => 'Siap diproses.'];
      }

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

      public function clearExpress(): void
      {
            session()->forget(self::EXPRESS_KEY);
      }

      /**
       * Memasukkan ulang item dari nota lama ke keranjang utama (Pesan Lagi).
       */
      public function reorderFromOrder(Order $order): array
      {
            $order->loadMissing('items');
            $addedCount = 0;
            $skippedNames = [];

            foreach ($order->items as $item) {
                  if (! $item->product_unit_id) {
                        $skippedNames[] = $item->product_name_snapshot;
                        continue;
                  }

                  $res = $this->add($item->product_unit_id, $item->qty);
                  if ($res['success']) {
                        $addedCount++;
                  } else {
                        $skippedNames[] = $item->product_name_snapshot;
                  }
            }

            if ($addedCount === 0) {
                  return [
                        'success' => false,
                        'message' => 'Maaf, stok barang dari pesanan ini sedang kosong semua.',
                  ];
            }

            $msg = "{$addedCount} item dimasukkan kembali ke keranjang.";
            if (! empty($skippedNames)) {
                  $msg .= ' (' . implode(', ', $skippedNames) . ' dilewati karena stok habis).';
            }

            return ['success' => true, 'message' => $msg];
      }

      private function hydrateCart(array $rawCart, string $sessionKey): array
      {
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
                        'price' => (float) $unit->price,
                        'qty' => $qty,
                        'subtotal' => $subtotal,
                  ];
            }

            if ($cleanedCart !== $rawCart) {
                  session([$sessionKey => $cleanedCart]);
            }

            return [
                  'items' => $items,
                  'total_items' => $totalItems,
                  'total_amount' => $totalAmount,
            ];
      }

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