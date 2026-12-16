<?php

namespace App\Jobs;

use App\Models\PhoneVerification;
use App\Services\WhatsAppGatewayService;
use App\Support\PhoneNormalizer;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class SendWhatsAppReplyJob implements ShouldQueue
{
      use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

      public int $tries = 2;
      public int $timeout = 8;

      public function __construct(public string $verificationId) {}

      public function handle(WhatsAppGatewayService $gateway): void
      {
            $ticket = PhoneVerification::find($this->verificationId);

            if (! $ticket || ! $ticket->phone || $ticket->isExpired()) {
                  return;
            }

            $resumeUrl = URL::temporarySignedRoute(
                  'wa.verify.resume',
                  now()->addMinutes((int) config('whatsapp.otp_ttl_minutes', 15)),
                  ['ticket' => $ticket->id]
            );

            $localPhone = PhoneNormalizer::toLocal($ticket->phone);

            $message = "✅ *Nomor {$localPhone} berhasil terverifikasi!*\n\n"
                  . "Silakan ketuk tautan di bawah ini untuk langsung melanjutkan pesanan Anda di *Warung Kangkin*:\n"
                  . "{$resumeUrl}\n\n"
                  . "_Tautan berlaku 15 menit dan hanya dapat digunakan satu kali._";

            $gateway->sendTextMessage($ticket->phone, $message);
      }
}