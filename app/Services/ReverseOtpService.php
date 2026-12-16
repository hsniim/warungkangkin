<?php

namespace App\Services;

use App\Jobs\SendWhatsAppReplyJob;
use App\Models\Order;
use App\Models\PhoneVerification;
use App\Models\User;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;

class ReverseOtpService
{
      private const COOKIE = 'wk_verified';

      public function __construct(private WhatsAppGatewayService $gateway) {}

      /**
       * Buat tiket verifikasi baru dan simpan salinan seluruh session keranjang + draf checkout
       * agar tetap utuh walaupun pembeli kembali lewat In-App Browser WhatsApp.
       */
      public function createTicket(string $purpose = 'checkout', array $checkoutDraft = []): PhoneVerification
      {
            $cartSessionKeys = [];
            foreach (session()->all() as $key => $value) {
                  if (is_string($key) && str_contains(strtolower($key), 'cart')) {
                        $cartSessionKeys[$key] = $value;
                  }
            }

            $ttl = (int) config('whatsapp.otp_ttl_minutes', 15);

            return PhoneVerification::create([
                  'code' => PhoneVerification::generateSafeCode(),
                  'purpose' => $purpose,
                  'payload_snapshot' => [
                        'session_cart_keys' => $cartSessionKeys,
                        'checkout_form' => $checkoutDraft,
                        'user_id' => Auth::id(),
                  ],
                  'status' => 'pending',
                  'expires_at' => now()->addMinutes($ttl),
            ]);
      }

      /**
       * Proses pesan masuk dari webhook WhatsApp secara sinkron (< 50ms) sebelum membalas chat.
       */
      public function handleIncomingMessage(string $rawSenderPhone, string $messageBody): ?PhoneVerification
      {
            $this->gateway->recordSuccess();

            if (! preg_match('/\bVERIF[\s\-:]*([A-Z0-9]{6})\b/i', $messageBody, $matches)) {
                  return null;
            }

            $code = strtoupper($matches[1]);
            $localPhone = PhoneNormalizer::toLocal($rawSenderPhone);

            if (! PhoneNormalizer::isValidIndonesianMobile($localPhone)) {
                  return null;
            }

            $verifiedTicket = DB::transaction(function () use ($code, $localPhone) {
                  $ticket = PhoneVerification::where('code', $code)
                        ->where('status', 'pending')
                        ->where('expires_at', '>', now())
                        ->lockForUpdate()
                        ->first();

                  if (! $ticket) {
                        return null;
                  }

                  $ticket->update([
                        'phone' => $localPhone,
                        'status' => 'verified',
                        'verified_at' => now(),
                  ]);

                  // Jika dibuat oleh user yang sedang login, tandai nomor akunnya terverifikasi
                  $userId = $ticket->payload_snapshot['user_id'] ?? null;
                  if ($userId) {
                        // Nomor yang sudah dipakai akun lain (terverifikasi atau tidak) tidak boleh dipindahkan
                        $phoneTakenByOther = User::whereIn('phone', PhoneNormalizer::variants($localPhone))
                              ->where('id', '!=', $userId)
                              ->exists();

                        if (! $phoneTakenByOther) {
                              User::whereKey($userId)->update([
                                    'phone' => $localPhone,
                                    'phone_verified_at' => now(),
                              ]);
                        }
                  }

                  return $ticket->fresh();
            });

            if ($verifiedTicket) {
                  SendWhatsAppReplyJob::dispatch($verifiedTicket->id);
            }

            return $verifiedTicket;
      }

      /**
       * Periksa apakah nomor HP sudah terverifikasi lewat WhatsApp di akun, sesi, atau perangkat ini.
       */
      public function isPhoneTrusted(string $phone): bool
      {
            $localPhone = PhoneNormalizer::toLocal($phone);
            if (! PhoneNormalizer::isValidIndonesianMobile($localPhone)) {
                  return false;
            }

            $variants = PhoneNormalizer::variants($localPhone);

            if (Auth::check()) {
                  $user = Auth::user();
                  if ($user->phone_verified_at !== null && in_array(PhoneNormalizer::toLocal((string) $user->phone), $variants, true)) {
                        return true;
                  }
            }

            // Status terverifikasi terikat pada PERANGKAT ini (sesi atau cookie terenkripsi),
            // bukan pada nomornya: orang lain yang mengetik nomor yang sama tidak ikut dipercaya.
            $sessionVerified = PhoneNormalizer::toLocal((string) session('wa_verified_phone', ''));
            if ($sessionVerified !== '' && $sessionVerified === $localPhone) {
                  return true;
            }

            return in_array($localPhone, $this->cookiePhones(), true);
      }

      /** Nomor-nomor yang sudah dibuktikan perangkat ini (cookie terenkripsi Laravel, berlaku 90 hari). */
      public function cookiePhones(): array
      {
            $raw = request()->cookie(self::COOKIE);
            if (! is_string($raw) || $raw === '') {
                  return [];
            }

            return array_values(array_filter(
                  explode(',', $raw),
                  fn($p) => PhoneNormalizer::isValidIndonesianMobile($p)
            ));
      }

      /** Ingat nomor terverifikasi di perangkat ini (dan di sesi). */
      public function rememberPhone(string $localPhone): void
      {
            $phones = array_values(array_unique(array_merge($this->cookiePhones(), [$localPhone])));
            $phones = array_slice($phones, -5);

            session([
                  'wa_verified_phone' => $localPhone,
                  'wa_verified_at' => now()->toIso8601String(),
                  'last_customer_phone' => $localPhone,
            ]);

            Cookie::queue(Cookie::make(self::COOKIE, implode(',', $phones), 60 * 24 * 90, '/', null, request()->isSecure(), false, 'lax'));
      }
}