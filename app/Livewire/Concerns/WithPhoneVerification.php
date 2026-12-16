<?php

namespace App\Livewire\Concerns;

use App\Models\PhoneVerification;
use App\Services\ReverseOtpService;
use App\Services\WhatsAppGatewayService;
use App\Support\PhoneNormalizer;

/**
 * Verifikasi nomor lewat WhatsApp (Reverse OTP) untuk komponen selain Checkout
 * (halaman Pesanan dan Daftar). Komponen pemakai wajib mendefinisikan:
 *   - verificationPurpose(): string   ('orders' | 'register')
 *   - afterPhoneVerified(string $localPhone): void
 */
trait WithPhoneVerification
{
      public bool $waGatewayAvailable = false;
      public ?string $verificationTicketId = null;
      public ?string $verificationCode = null;
      public ?string $verificationWaUrl = null;
      public bool $showVerificationModal = false;

      abstract protected function verificationPurpose(): string;

      abstract protected function afterPhoneVerified(string $localPhone): void;

      public function startPhoneVerification(ReverseOtpService $otpService, WhatsAppGatewayService $waGateway): void
      {
            $this->waGatewayAvailable = $waGateway->isAvailable();

            if (! $this->waGatewayAvailable) {
                  $this->dispatch('toast', message: 'Layanan verifikasi WhatsApp sedang tidak aktif. Coba lagi nanti.', type: 'error');
                  return;
            }

            $ticket = $otpService->createTicket($this->verificationPurpose(), []);

            $this->verificationTicketId = $ticket->id;
            $this->verificationCode = $ticket->code;
            $this->verificationWaUrl = $waGateway->buildClickToChatUrl($ticket->code);
            $this->showVerificationModal = true;
      }

      public function checkPhoneVerification(ReverseOtpService $otpService): void
      {
            if (! $this->verificationTicketId) {
                  return;
            }

            $ticket = PhoneVerification::find($this->verificationTicketId);
            if (! $ticket) {
                  return;
            }

            if ($ticket->isExpired()) {
                  $this->cancelPhoneVerification();
                  $this->dispatch('toast', message: 'Kode verifikasi kedaluwarsa. Silakan buat kode baru.', type: 'error');
                  return;
            }

            if ($ticket->status === 'verified' && $ticket->phone) {
                  $local = PhoneNormalizer::toLocal($ticket->phone);
                  $otpService->rememberPhone($local);

                  $this->cancelPhoneVerification();
                  $this->afterPhoneVerified($local);
                  $this->dispatch('toast', message: "Nomor {$local} berhasil terverifikasi!", type: 'success');
            }
      }

      public function cancelPhoneVerification(): void
      {
            $this->showVerificationModal = false;
            $this->verificationTicketId = null;
            $this->verificationCode = null;
            $this->verificationWaUrl = null;
      }
}