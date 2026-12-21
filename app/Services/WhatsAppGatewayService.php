<?php

namespace App\Services;

use App\Models\PhoneVerification;
use App\Support\PhoneNormalizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppGatewayService
{
      private const KEY_STATUS = 'wa_gateway:status';
      private const KEY_FAIL_COUNT = 'wa_gateway:fail_count';
      private const KEY_LAST_OK = 'wa_gateway:last_ok_at';
      private const KEY_LAST_ERROR = 'wa_gateway:last_error';
      private const KEY_OPENED_AT = 'wa_gateway:circuit_opened_at';

      public function isConfigured(): bool
      {
            $driver = (string) config('whatsapp.driver', 'disabled');
            $businessNumber = PhoneNormalizer::toInternational((string) config('whatsapp.business_number', ''));

            if ($driver === 'disabled' || $businessNumber === '') {
                  return false;
            }

            if ($driver === 'cloud_api') {
                  return config('whatsapp.cloud_api.phone_number_id') !== ''
                        && config('whatsapp.cloud_api.access_token') !== '';
            }

            if ($driver === 'waha') {
                  return config('whatsapp.waha.base_url') !== '';
            }

            return false;
      }

      /**
       * Cek apakah gateway siap menerima verifikasi, atau sedang fallback (circuit open).
       */
      public function isAvailable(): bool
      {
            if (! $this->isConfigured()) {
                  return false;
            }

            $status = Cache::get(self::KEY_STATUS, 'healthy');

            if ($status === 'healthy') {
                  return true;
            }

            if ($status === 'down') {
                  $openedAt = (int) Cache::get(self::KEY_OPENED_AT, 0);
                  $cooldown = (int) config('whatsapp.circuit_breaker_cooldown_seconds', 300);

                  // Izinkan percobaan ulang (half-open) setelah masa cooldown berlalu
                  return $openedAt > 0 && (now()->timestamp - $openedAt) >= $cooldown;
            }

            return false;
      }

      public function getHealthSummary(): array
      {
            return [
                  'configured' => $this->isConfigured(),
                  'available' => $this->isAvailable(),
                  'driver' => config('whatsapp.driver', 'disabled'),
                  'status' => $this->isConfigured() ? Cache::get(self::KEY_STATUS, 'healthy') : 'disabled',
                  'fail_count' => (int) Cache::get(self::KEY_FAIL_COUNT, 0),
                  'last_ok_at' => Cache::get(self::KEY_LAST_OK),
                  'last_error' => Cache::get(self::KEY_LAST_ERROR),
            ];
      }

      public function recordSuccess(): void
      {
            Cache::forget(self::KEY_FAIL_COUNT);
            Cache::forget(self::KEY_OPENED_AT);
            Cache::forget(self::KEY_LAST_ERROR);
            Cache::put(self::KEY_STATUS, 'healthy', now()->addHours(12));
            Cache::put(self::KEY_LAST_OK, now()->toIso8601String(), now()->addHours(12));
      }

      public function recordFailure(string $reason): void
      {
            $fails = (int) Cache::get(self::KEY_FAIL_COUNT, 0) + 1;
            Cache::put(self::KEY_FAIL_COUNT, $fails, now()->addMinutes(15));
            Cache::put(self::KEY_LAST_ERROR, substr($reason, 0, 250), now()->addHours(6));

            if ($fails >= 3) {
                  Cache::put(self::KEY_STATUS, 'down', now()->addHours(6));
                  Cache::put(self::KEY_OPENED_AT, now()->timestamp, now()->addHours(6));
                  Log::warning('WhatsApp Gateway Circuit Breaker OPENED', ['fails' => $fails, 'reason' => $reason]);
            }
      }

      /**
       * Sensor rasio webhook macet: jika >= 5 tiket dibuat dalam 15 menit tanpa satu pun terverifikasi.
       */
      public function evaluateWebhookHealth(): void
      {
            if (! $this->isConfigured()) {
                  return;
            }

            $windowStart = now()->subMinutes(15);
            $totalRecent = PhoneVerification::where('created_at', '>=', $windowStart)->count();

            if ($totalRecent >= 5) {
                  $verifiedRecent = PhoneVerification::where('created_at', '>=', $windowStart)
                        ->whereIn('status', ['verified', 'consumed'])
                        ->count();

                  if ($verifiedRecent === 0) {
                        Cache::put(self::KEY_STATUS, 'degraded', now()->addMinutes(30));
                        Cache::put(self::KEY_LAST_ERROR, 'Webhook tidak menerima konfirmasi dari 5+ tiket terakhir.', now()->addHours(2));
                  }
            }
      }

      /**
       * Sensor aktif berkala untuk mengecek koneksi sesi gateway mandiri (WAHA/Baileys).
       */
      public function pingHealth(): void
      {
            if (! $this->isConfigured()) {
                  return;
            }

            $this->evaluateWebhookHealth();

            if (config('whatsapp.driver') !== 'waha') {
                  return;
            }

            try {
                  $baseUrl = config('whatsapp.waha.base_url');
                  $session = config('whatsapp.waha.session', 'default');
                  $apiKey = (string) config('whatsapp.waha.api_key', '');

                  $request = Http::timeout(3);
                  if ($apiKey !== '') {
                        $request = $request->withHeaders(['X-Api-Key' => $apiKey]);
                  }

                  $response = $request->get("{$baseUrl}/api/sessions/{$session}");
                  $sessionStatus = strtoupper((string) $response->json('status'));

                  if ($response->successful() && in_array($sessionStatus, ['WORKING', 'CONNECTED'], true)) {
                        $this->recordSuccess();
                  } else {
                        $this->recordFailure('Sesi WAHA tidak aktif: ' . ($sessionStatus ?: $response->status()));
                  }
            } catch (Throwable $e) {
                  $this->recordFailure('Gagal menghubungi WAHA: ' . $e->getMessage());
            }
      }

      public function buildClickToChatUrl(string $code): string
      {
            $businessNumber = PhoneNormalizer::toInternational((string) config('whatsapp.business_number', ''));
            $text = rawurlencode("VERIF {$code}");

            return "https://wa.me/{$businessNumber}?text={$text}";
      }

      public function verifyWebhookSignature(Request $request): bool
      {
            $driver = (string) config('whatsapp.driver', 'disabled');

            if ($driver === 'cloud_api') {
                  $appSecret = (string) config('whatsapp.cloud_api.app_secret', '');
                  // Gagal-tertutup: tanpa secret, webhook tidak boleh dipercaya
                  if ($appSecret === '') {
                        return false;
                  }

                  $signatureHeader = (string) $request->header('X-Hub-Signature-256', '');
                  $expected = 'sha256=' . hash_hmac('sha256', $request->getContent(), $appSecret);

                  return $signatureHeader !== '' && hash_equals($expected, $signatureHeader);
            }

            if ($driver === 'waha') {
                  $secret = (string) config('whatsapp.waha.webhook_secret', '');
                  if ($secret === '') {
                        return false;
                  }

                  return hash_equals($secret, (string) $request->header('X-Webhook-Secret', ''));
            }

            return false;
      }

      /**
       * Ekstrak pesan teks masuk dari payload webhook Meta Cloud API maupun WAHA.
       *
       * @return array<int, array{from: string, body: string, message_id: string}>
       */
      public function extractIncomingMessages(array $payload): array
      {
            $messages = [];

            // 1. Format Meta WhatsApp Cloud API
            if (isset($payload['entry']) && is_array($payload['entry'])) {
                  foreach ($payload['entry'] as $entry) {
                        foreach ($entry['changes'] ?? [] as $change) {
                              $value = $change['value'] ?? [];
                              foreach ($value['messages'] ?? [] as $msg) {
                                    if (($msg['type'] ?? '') === 'text' && isset($msg['from'], $msg['text']['body'])) {
                                          $messages[] = [
                                                'from' => PhoneNormalizer::toInternational((string) $msg['from']),
                                                'body' => trim((string) $msg['text']['body']),
                                                'message_id' => (string) ($msg['id'] ?? ''),
                                          ];
                                    }
                              }
                        }
                  }
            }

            // 2. Format WAHA / Baileys
            if (($payload['event'] ?? '') === 'message' && isset($payload['payload']) && is_array($payload['payload'])) {
                  $msg = $payload['payload'];
                  if (empty($msg['fromMe']) && isset($msg['from'], $msg['body'])) {
                        $rawFrom = explode('@', (string) $msg['from'])[0];
                        $messages[] = [
                              'from' => PhoneNormalizer::toInternational($rawFrom),
                              'body' => trim((string) $msg['body']),
                              'message_id' => (string) ($msg['id'] ?? ''),
                        ];
                  }
            }

            return $messages;
      }

      public function sendTextMessage(string $toInternationalPhone, string $text): bool
      {
            if (! $this->isConfigured()) {
                  return false;
            }

            $driver = (string) config('whatsapp.driver');
            $recipient = PhoneNormalizer::toInternational($toInternationalPhone);

            try {
                  if ($driver === 'cloud_api') {
                        $version = config('whatsapp.cloud_api.graph_version', 'v21.0');
                        $phoneNumberId = config('whatsapp.cloud_api.phone_number_id');
                        $token = config('whatsapp.cloud_api.access_token');

                        $response = Http::timeout(6)
                              ->withToken($token)
                              ->post("https://graph.facebook.com/{$version}/{$phoneNumberId}/messages", [
                                    'messaging_product' => 'whatsapp',
                                    'recipient_type' => 'individual',
                                    'to' => $recipient,
                                    'type' => 'text',
                                    'text' => [
                                          'preview_url' => false,
                                          'body' => $text,
                                    ],
                              ]);

                        if ($response->successful()) {
                              $this->recordSuccess();
                              return true;
                        }

                        $this->recordFailure('Cloud API HTTP ' . $response->status() . ': ' . $response->body());
                        return false;
                  }

                  if ($driver === 'waha') {
                        $baseUrl = config('whatsapp.waha.base_url');
                        $session = config('whatsapp.waha.session', 'default');
                        $apiKey = (string) config('whatsapp.waha.api_key', '');

                        $req = Http::timeout(6);
                        if ($apiKey !== '') {
                              $req = $req->withHeaders(['X-Api-Key' => $apiKey]);
                        }

                        $response = $req->post("{$baseUrl}/api/sendText", [
                              'session' => $session,
                              'chatId' => "{$recipient}@c.us",
                              'text' => $text,
                        ]);

                        if ($response->successful()) {
                              $this->recordSuccess();
                              return true;
                        }

                        $this->recordFailure('WAHA HTTP ' . $response->status() . ': ' . $response->body());
                        return false;
                  }
            } catch (Throwable $e) {
                  $this->recordFailure('Exception WA send: ' . $e->getMessage());
            }

            return false;
      }
}