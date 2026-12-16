<?php

namespace App\Console\Commands;

use App\Actions\CancelOrderAction;
use App\Models\AdminAuditLog;
use App\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class ProcessOverdueCodOrders extends Command
{
      protected $signature = 'warung:process-overdue-cod';
      protected $description = 'Tandai pesanan COD yang terlambat diambil dan batalkan otomatis jika melewati tenggang maksimal.';

      public function handle(CancelOrderAction $cancelAction): int
      {
            $warningMinutes = (int) config('whatsapp.cod_grace_warning_minutes', 60);
            $cancelMinutes = (int) config('whatsapp.cod_auto_cancel_minutes', 180);
            $now = now('Asia/Jakarta');

            $orders = Order::where('payment_method', 'cod')
                  ->whereIn('order_status', ['pending', 'confirmed', 'preparing', 'ready'])
                  ->get();

            $warned = 0;
            $cancelled = 0;

            foreach ($orders as $order) {
                  $slotEnd = $this->resolveSlotEnd($order);
                  if (! $slotEnd) {
                        continue;
                  }

                  if ($now->greaterThanOrEqualTo($slotEnd->copy()->addMinutes($cancelMinutes))) {
                        $previousStatus = $order->order_status;

                        $result = $cancelAction->execute(
                              $order->id,
                              'system',
                              'Pesanan COD dibatalkan otomatis karena melewati batas waktu pengambilan.'
                        );

                        if (! ($result['ok'] ?? false)) {
                              continue;
                        }

                        $order->update(['cancellation_reason' => 'cod_no_show']);

                        if ($order->user_id) {
                              User::whereKey($order->user_id)->increment('no_show_count');
                        }

                        AdminAuditLog::record(
                              'system.cod_auto_cancelled',
                              $order,
                              ['order_status' => $previousStatus],
                              ['order_status' => 'cancelled', 'reason' => 'cod_no_show']
                        );

                        $cancelled++;
                        continue;
                  }

                  if ($order->overdue_notified_at === null && $now->greaterThanOrEqualTo($slotEnd->copy()->addMinutes($warningMinutes))) {
                        $order->update(['overdue_notified_at' => now()]);
                        $warned++;
                  }
            }

            $this->info("Selesai: {$warned} ditandai terlambat, {$cancelled} dibatalkan otomatis.");

            return self::SUCCESS;
      }

      private function resolveSlotEnd(Order $order): ?Carbon
      {
            $slot = (string) $order->pickup_time_slot;
            if (! preg_match('/(\d{1,2}:\d{2})(?:\s*-\s*(\d{1,2}:\d{2}))?/', $slot, $matches)) {
                  return null;
            }

            $endTime = $matches[2] ?? $matches[1];
            $date = ($order->created_at ?? now())->copy()->timezone('Asia/Jakarta')->format('Y-m-d');

            return Carbon::createFromFormat('Y-m-d H:i', "{$date} {$endTime}", 'Asia/Jakarta');
      }
}