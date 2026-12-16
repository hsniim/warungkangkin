<?php

namespace App\Http\Controllers;

use App\Models\PhoneVerification;
use App\Services\ReverseOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class WhatsAppResumeController extends Controller
{
      public function __invoke(Request $request, string $ticket): Response|RedirectResponse
      {
            // 1. Jangan hanguskan tiket jika request berasal dari crawler pratinjau tautan WhatsApp
            $ua = strtolower((string) $request->userAgent());
            if ($this->isLinkPreviewBot($ua)) {
                  return response(
                        '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Lanjutkan Belanja - Warung Kangkin</title></head><body>Nomor terverifikasi. Ketuk tautan ini di WhatsApp untuk melanjutkan pesanan.</body></html>',
                        200,
                        ['Content-Type' => 'text/html; charset=UTF-8']
                  );
            }

            $fingerprint = hash('sha256', ($request->ip() ?? '') . '|' . ($request->userAgent() ?? ''));

            $result = DB::transaction(function () use ($ticket, $fingerprint) {
                  $record = PhoneVerification::whereKey($ticket)->lockForUpdate()->first();

                  if (! $record) {
                        return ['ok' => false, 'reason' => 'Tautan verifikasi tidak ditemukan.'];
                  }

                  if ($record->isExpired()) {
                        if ($record->status === 'pending') {
                              $record->update(['status' => 'expired']);
                        }
                        return ['ok' => false, 'reason' => 'Tautan verifikasi sudah kedaluwarsa. Silakan ulangi verifikasi.'];
                  }

                  // Izinkan klik ganda dari perangkat yang sama dalam 60 detik pertama
                  if ($record->status === 'consumed') {
                        $withinGrace = $record->consumer_fingerprint === $fingerprint
                              && $record->consumed_at !== null
                              && $record->consumed_at->diffInSeconds(now()) <= 60;

                        if (! $withinGrace) {
                              return ['ok' => false, 'reason' => 'Tautan verifikasi ini sudah digunakan.'];
                        }

                        return ['ok' => true, 'record' => $record];
                  }

                  if ($record->status !== 'verified') {
                        return ['ok' => false, 'reason' => 'Nomor belum terverifikasi di WhatsApp.'];
                  }

                  $record->update([
                        'status' => 'consumed',
                        'consumed_at' => now(),
                        'consumer_fingerprint' => $fingerprint,
                  ]);

                  return ['ok' => true, 'record' => $record->fresh()];
            });

            if (! $result['ok']) {
                  return redirect()->route('checkout')->with('error', $result['reason']);
            }

            /** @var PhoneVerification $record */
            $record = $result['record'];
            $snapshot = $record->payload_snapshot ?? [];

            // 2. Pulihkan isi keranjang & draf checkout ke session browser baru (In-App Browser WA)
            if (! empty($snapshot['session_cart_keys']) && is_array($snapshot['session_cart_keys'])) {
                  session($snapshot['session_cart_keys']);
            }

            if (! empty($snapshot['checkout_form']) && is_array($snapshot['checkout_form'])) {
                  session(['wa_verified_checkout_draft' => $snapshot['checkout_form']]);
            }

            app(ReverseOtpService::class)->rememberPhone((string) $record->phone);

            [$targetRoute, $message] = match ($record->purpose) {
                  'register' => ['customer.register', "Nomor {$record->phone} berhasil diverifikasi! Silakan lengkapi pendaftaran."],
                  'orders' => ['orders.index', "Nomor {$record->phone} berhasil diverifikasi! Pesanan Anda tampil di bawah."],
                  default => ['checkout', "Nomor {$record->phone} berhasil diverifikasi! Silakan lanjutkan pesanan Anda."],
            };

            return redirect()->route($targetRoute)->with('success', $message);
      }

      private function isLinkPreviewBot(string $userAgent): bool
      {
            if ($userAgent === '') {
                  return false;
            }

            foreach (['whatsapp', 'facebookexternalhit', 'facebot', 'twitterbot', 'telegrambot', 'preview', 'crawler', 'spider'] as $bot) {
                  if (str_contains($userAgent, $bot)) {
                        return true;
                  }
            }

            return false;
      }
}