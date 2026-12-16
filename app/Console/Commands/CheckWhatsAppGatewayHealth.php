<?php

namespace App\Console\Commands;

use App\Services\WhatsAppGatewayService;
use Illuminate\Console\Command;

class CheckWhatsAppGatewayHealth extends Command
{
      protected $signature = 'warung:wa-health';
      protected $description = 'Periksa kesehatan koneksi WhatsApp Gateway dan rasio respons webhook.';

      public function handle(WhatsAppGatewayService $gateway): int
      {
            $gateway->pingHealth();
            $summary = $gateway->getHealthSummary();

            $this->info('Status WA Gateway: ' . $summary['status']);

            return self::SUCCESS;
      }
}