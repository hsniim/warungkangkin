<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CancelExpiredOrders extends Command
{
    protected $signature = 'orders:cancel-expired';

    protected $description = 'Membatalkan pesanan Transfer/QRIS yang melewati batas waktu 30 menit dan mengembalikan stok';

    public function handle(): int
    {
        $expiredIds = Order::where('order_status', 'pending')
            ->where('payment_status', 'unpaid')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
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
                        Product::where('id', $item->product_id)->increment('stock_qty', $restoreQty);
                        Product::where('id', $item->product_id)
                            ->where('sold_count', '>=', $item->qty)
                            ->decrement('sold_count', $item->qty);
                    }
                }

                $order->update([
                    'order_status' => 'cancelled',
                    'payment_status' => 'cancelled',
                ]);

                $count++;
            });
        }

        if ($count > 0) {
            $this->info("{$count} pesanan kadaluarsa berhasil dibatalkan.");
        }

        return self::SUCCESS;
    }
}