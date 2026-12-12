<?php

namespace App\Console\Commands;

use App\Services\OrderService;
use Illuminate\Console\Command;

class CancelExpiredOrders extends Command
{
    protected $signature = 'orders:cancel-expired';

    protected $description = 'Membatalkan pesanan Transfer/QRIS yang melewati batas waktu 30 menit dan mengembalikan stok';

    public function handle(OrderService $orderService): int
    {
        $count = $orderService->cancelExpiredOrders();

        if ($count > 0) {
            $this->info("{$count} pesanan kadaluarsa berhasil dibatalkan.");
        }

        return self::SUCCESS;
    }
}