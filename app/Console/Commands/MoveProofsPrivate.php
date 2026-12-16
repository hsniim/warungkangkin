<?php

namespace App\Console\Commands;

use App\Models\Order;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MoveProofsPrivate extends Command
{
      protected $signature = 'warung:move-proofs';

      protected $description = 'Memindahkan foto bukti bayar lama dari storage publik ke storage privat (aman diulang)';

      public function handle(): int
      {
            $moved = 0;

            Order::whereNotNull('payment_proof_path')->chunkById(200, function ($orders) use (&$moved) {
                  foreach ($orders as $order) {
                        $path = ltrim((string) $order->payment_proof_path, '/');
                        if ($path === '' || str_contains($path, '..')) {
                              continue;
                        }

                        if (Storage::disk('public')->exists($path)) {
                              if (! Storage::disk('local')->exists($path)) {
                                    Storage::disk('local')->put($path, Storage::disk('public')->get($path));
                              }
                              Storage::disk('public')->delete($path);
                              $moved++;
                        }

                        if (Storage::disk('local')->exists($path) && $order->payment_proof_disk !== 'local') {
                              $order->forceFill(['payment_proof_disk' => 'local'])->saveQuietly();
                        }
                  }
            });

            $this->info("{$moved} foto bukti dipindahkan ke penyimpanan privat.");

            return self::SUCCESS;
      }
}