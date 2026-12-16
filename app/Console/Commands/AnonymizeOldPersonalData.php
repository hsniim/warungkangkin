<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Models\PhoneVerification;
use Illuminate\Console\Command;

class AnonymizeOldPersonalData extends Command
{
      protected $signature = 'warung:anonymize-pdp';
      protected $description = 'Anonimkan data pribadi pelanggan pada pesanan lama (UU PDP) dan bersihkan tiket verifikasi kedaluwarsa.';

      public function handle(): int
      {
            $days = max(90, (int) config('whatsapp.pdp_retention_days', 365));
            $cutoff = now()->subDays($days);

            $affectedOrders = Order::whereIn('order_status', ['completed', 'cancelled'])
                  ->where('created_at', '<', $cutoff)
                  ->where('customer_phone', 'not like', 'ANON-%')
                  ->update([
                        'customer_name' => 'Pelanggan Terarsip',
                        'customer_phone' => 'ANON-' . substr(hash('sha256', (string) config('app.key')), 0, 10),
                  ]);

            $deletedTickets = PhoneVerification::where('expires_at', '<', now()->subDays(7))->delete();

            $this->info("Anonimisasi PDP: {$affectedOrders} pesanan lama dianonimkan, {$deletedTickets} tiket lama dihapus.");

            return self::SUCCESS;
      }
}