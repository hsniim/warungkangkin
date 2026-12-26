<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\OrderNotification;
use App\Models\StockLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PruneOldData extends Command
{
    protected $signature = 'app:prune-old-data';

    protected $description = 'Membersihkan foto bukti bayar pesanan batal (> 90 hari) log mutasi stok lama (> 2 tahun), dan pemberitahuan pembeli (> 30 hari) tanpa menghapus data transaksi';

    public function handle(): int
    {
        $cancelledOrdersWithProof = Order::where('order_status', 'cancelled')
            ->whereNotNull('payment_proof_path')
            ->where('updated_at', '<', now()->subDays(90))
            ->get();

        $deletedFiles = 0;
        foreach ($cancelledOrdersWithProof as $order) {
            if ($order->proofDisk()) {
                $order->deleteProofFile();
                $deletedFiles++;
            }
            $order->update(['payment_proof_path' => null]);
        }

        $deletedLogs = StockLog::where('created_at', '<', now()->subYears(2))->delete();

        // Pemberitahuan pembeli hanya berguna sebentar; simpan 30 hari saja agar tabel tetap kecil
        $deletedNotifications = OrderNotification::where('created_at', '<', now()->subDays(30))->delete();

        $this->info("Pembersihan selesai: {$deletedFiles} file bukti batal dihapus, {$deletedLogs} log stok lama dipangkas, {$deletedNotifications} pemberitahuan lama dihapus.");

        return self::SUCCESS;
    }
}