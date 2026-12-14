<?php

namespace App\Actions;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class CancelOrderAction
{
      /**
       * Batalkan pesanan secara atomik dan kembalikan stok ke katalog.
       *
       * @param  string  $actor  'customer' | 'admin' | 'system'
       * @return array{ok: bool, message: string, order?: Order}
       */
      public function execute(int $orderId, string $actor = 'system', ?string $reason = null): array
      {
            return DB::transaction(function () use ($orderId, $actor, $reason) {
                  $order = Order::with('items')->lockForUpdate()->findOrFail($orderId);

                  if ($order->order_status === 'cancelled') {
                        return [
                              'ok' => false,
                              'message' => 'Pesanan ini sudah berstatus dibatalkan.',
                        ];
                  }

                  if ($order->order_status === 'completed') {
                        return [
                              'ok' => false,
                              'message' => 'Pesanan yang sudah selesai diambil tidak dapat dibatalkan.',
                        ];
                  }

                  if ($actor === 'customer') {
                        $canCancelCod = $order->payment_method === 'cod' && $order->order_status === 'confirmed';
                        $canCancelOnline = in_array($order->payment_method, ['qris', 'transfer'], true)
                              && $order->order_status === 'pending'
                              && $order->payment_status === 'unpaid';

                        if (! $canCancelCod && ! $canCancelOnline) {
                              return [
                                    'ok' => false,
                                    'message' => 'Pesanan sudah diproses atau sedang diverifikasi pembayarannya, tidak dapat dibatalkan langsung.',
                              ];
                        }
                  }

                  $logNote = $reason ?? match ($actor) {
                        'customer' => 'Dibatalkan oleh pembeli',
                        'admin' => 'Dibatalkan oleh admin warung',
                        default => 'Dibatalkan otomatis (melewati batas waktu bayar)',
                  };

                  foreach ($order->items as $item) {
                        if ($item->product_id) {
                              $restoreQty = (int) ($item->conversion_qty_snapshot * $item->qty);
                              $product = Product::lockForUpdate()->find($item->product_id);

                              if ($product) {
                                    $product->increment('stock_qty', $restoreQty);

                                    if ($product->sold_count >= $item->qty) {
                                          $product->decrement('sold_count', $item->qty);
                                    }

                                    $product->refresh();
                                    $product->recordStockLog('cancel_restore', $restoreQty, $order->order_code, $logNote);
                              }
                        }
                  }

                  $order->update([
                        'order_status' => 'cancelled',
                        'payment_status' => 'cancelled',
                  ]);

                  return [
                        'ok' => true,
                        'message' => 'Pesanan berhasil dibatalkan dan stok dikembalikan.',
                        'order' => $order->fresh('items.product'),
                  ];
            });
      }
}