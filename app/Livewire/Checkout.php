<?php

namespace App\Livewire;

use App\Models\PaymentAccount;
use App\Models\PhoneVerification;
use App\Models\StoreSetting;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PickupSlotService;
use App\Services\ReverseOtpService;
use App\Services\WhatsAppGatewayService;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

class Checkout extends Component
{
      #[Url(except: 'cart')]
      public string $mode = 'cart';

      public string $idempotencyKey = '';
      public array $cartWarnings = [];
      public bool $showConfirmModal = false;

      public string $customer_name = '';
      public string $customer_phone = '';
      public string $pickup_time_slot = '';
      public string $payment_method = 'cod';
      public string $notes = '';

      // State Reverse WhatsApp OTP (siap diikat ke UI oleh frontend)
      public bool $waGatewayAvailable = false;
      public bool $isPhoneVerified = false;
      public ?string $verificationTicketId = null;
      public ?string $verificationCode = null;
      public ?string $verificationWaUrl = null;
      public ?string $verificationExpiresAt = null;
      public bool $showVerificationModal = false;

      public function mount(
            CartService $cartService,
            PickupSlotService $slotService,
            WhatsAppGatewayService $waGateway,
            ReverseOtpService $otpService
      ): void {
            $this->idempotencyKey = (string) Str::uuid();
            $this->waGatewayAvailable = $waGateway->isAvailable();

            // Pulihkan draf checkout jika pembeli kembali lewat tautan In-App Browser WhatsApp
            $draft = session()->pull('wa_verified_checkout_draft');
            if (is_array($draft)) {
                  $this->mode = (string) ($draft['mode'] ?? $this->mode);
                  $this->customer_name = (string) ($draft['customer_name'] ?? '');
                  $this->customer_phone = (string) ($draft['customer_phone'] ?? '');
                  $this->pickup_time_slot = (string) ($draft['pickup_time_slot'] ?? '');
                  $this->payment_method = (string) ($draft['payment_method'] ?? 'cod');
                  $this->notes = (string) ($draft['notes'] ?? '');
            }

            $activeCart = $this->mode === 'express'
                  ? $cartService->getExpressCart()
                  : $cartService->getCart();

            if (empty($activeCart['items'])) {
                  $this->redirectRoute('home', navigate: true);
                  return;
            }

            if (! empty($activeCart['warnings'])) {
                  $this->cartWarnings = $activeCart['warnings'];
                  if ($this->mode !== 'express') {
                        $cartService->acknowledgePriceChanges();
                  }
            }

            $slotInfo = $slotService->getAvailableSlots();
            if ($this->pickup_time_slot === '' || ! in_array($this->pickup_time_slot, $slotInfo['slots'], true)) {
                  $this->pickup_time_slot = $slotInfo['default_slot'];
            }

            if ($this->customer_phone === '') {
                  if (Auth::check()) {
                        $this->customer_name = $this->customer_name !== '' ? $this->customer_name : Auth::user()->name;
                        $this->customer_phone = Auth::user()->phone ?? '';
                  } else {
                        $this->customer_phone = (string) session('wa_verified_phone', session('last_customer_phone', ''));
                  }
            } elseif (session()->has('wa_verified_phone')) {
                  $this->customer_phone = (string) session('wa_verified_phone');
            }

            $this->isPhoneVerified = $this->customer_phone !== '' && $otpService->isPhoneTrusted($this->customer_phone);

            $availability = $this->getPaymentAvailability((float) $activeCart['total_amount'], $this->isPhoneVerified);
            if (! $availability['can_cod']) {
                  $this->payment_method = $availability['has_qris']
                        ? 'qris'
                        : ($availability['has_transfer'] ? 'transfer' : 'cod');
            }
      }

      public function updatedCustomerPhone(string $value, ReverseOtpService $otpService): void
      {
            $this->isPhoneVerified = $value !== '' && $otpService->isPhoneTrusted($value);
      }

      public function startPhoneVerification(
            CartService $cartService,
            ReverseOtpService $otpService,
            WhatsAppGatewayService $waGateway
      ): void {
            $this->waGatewayAvailable = $waGateway->isAvailable();

            if (! $this->waGatewayAvailable) {
                  $this->dispatch('toast', message: 'Layanan verifikasi WA sedang tidak aktif, Anda tetap dapat memesan langsung.', type: 'info');
                  return;
            }

            $ticket = $otpService->createTicket('checkout', [
                  'mode' => $this->mode,
                  'customer_name' => trim($this->customer_name),
                  'customer_phone' => PhoneNormalizer::toLocal($this->customer_phone),
                  'pickup_time_slot' => $this->pickup_time_slot,
                  'payment_method' => $this->payment_method,
                  'notes' => trim($this->notes),
            ]);

            $this->verificationTicketId = $ticket->id;
            $this->verificationCode = $ticket->code;
            $this->verificationWaUrl = $waGateway->buildClickToChatUrl($ticket->code);
            $this->verificationExpiresAt = $ticket->expires_at?->toIso8601String();
            $this->showVerificationModal = true;
      }

      /**
       * Dipanggil berkala (wire:poll.3s) saat modal verifikasi terbuka di browser utama.
       */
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
                  $this->showVerificationModal = false;
                  $this->verificationTicketId = null;
                  $this->dispatch('toast', message: 'Kode verifikasi kedaluwarsa. Silakan buat kode baru.', type: 'error');
                  return;
            }

            if ($ticket->isVerified() && $ticket->phone) {
                  $this->customer_phone = PhoneNormalizer::toLocal($ticket->phone);
                  $this->isPhoneVerified = true;
                  $this->showVerificationModal = false;
                  $this->verificationTicketId = null;

                  $otpService->rememberPhone($this->customer_phone);

                  $this->dispatch('toast', message: "Nomor {$this->customer_phone} berhasil terverifikasi!", type: 'success');
            }
      }

      public function cancelPhoneVerification(): void
      {
            $this->showVerificationModal = false;
            $this->verificationTicketId = null;
            $this->verificationCode = null;
            $this->verificationWaUrl = null;
      }

      public function reviewBeforeOrder(
            CartService $cartService,
            PickupSlotService $slotService,
            ReverseOtpService $otpService,
            WhatsAppGatewayService $waGateway
      ): void {
            if (! $this->validateCheckoutInput($cartService, $slotService, $otpService, $waGateway)) {
                  return;
            }

            $this->showConfirmModal = true;
      }

      public function placeOrder(
            OrderService $orderService,
            CartService $cartService,
            PickupSlotService $slotService,
            ReverseOtpService $otpService,
            WhatsAppGatewayService $waGateway
      ): void {
            $this->showConfirmModal = false;

            if (! $this->validateCheckoutInput($cartService, $slotService, $otpService, $waGateway)) {
                  return;
            }

            $normalizedPhone = PhoneNormalizer::toLocal($this->customer_phone);

            try {
                  $order = $orderService->createPickupOrder([
                        'customer_name' => trim($this->customer_name),
                        'customer_phone' => $normalizedPhone,
                        'pickup_time_slot' => $this->pickup_time_slot,
                        'payment_method' => $this->payment_method,
                        'notes' => trim($this->notes),
                  ], $this->mode, $this->idempotencyKey);

                  // Izinkan sesi browser pemesan mengakses nota ini secara sah
                  $allowed = session('allowed_order_codes', []);
                  if (! in_array($order->order_code, $allowed, true)) {
                        $allowed[] = $order->order_code;
                        session(['allowed_order_codes' => array_slice($allowed, -30)]);
                  }

                  session(['last_customer_phone' => $normalizedPhone]);

                  $this->dispatch('cart-updated', totalItems: $cartService->getCart()['total_items']);
                  $this->redirectRoute('orders.show', ['order' => $order->order_code, 'token' => $order->access_token], navigate: true);
            } catch (RuntimeException $e) {
                  $this->dispatch('toast', message: $e->getMessage(), type: 'error');
            }
      }

      private function validateCheckoutInput(
            CartService $cartService,
            PickupSlotService $slotService,
            ReverseOtpService $otpService,
            WhatsAppGatewayService $waGateway
      ): bool {
            $slotInfo = $slotService->getAvailableSlots();

            try {
                  $this->validate([
                        'customer_name' => ['required', 'string', 'min:2', 'max:100'],
                        'customer_phone' => ['required', 'string', 'min:10', 'max:16', 'regex:/^(\+62|62|0)8[1-9][0-9]{7,11}$/'],
                        'pickup_time_slot' => ['required', 'string', Rule::in($slotInfo['slots'])],
                        'payment_method' => ['required', 'in:cod,transfer,qris'],
                        'notes' => ['nullable', 'string', 'max:300'],
                  ], [
                        'customer_name.required' => 'Nama pemesan wajib diisi.',
                        'customer_phone.required' => 'Nomor WhatsApp wajib diisi untuk konfirmasi pengambilan.',
                        'customer_phone.min' => 'Nomor WhatsApp minimal 10 digit (contoh: 081234567890).',
                        'customer_phone.regex' => 'Format nomor WhatsApp Indonesia tidak valid (contoh: 081234567890).',
                        'pickup_time_slot.in' => 'Slot waktu pengambilan tidak valid atau sudah terlewat.',
                        'payment_method.in' => 'Metode pembayaran tidak valid.',
                        'notes.max' => 'Catatan maksimal 300 karakter.',
                  ]);
            } catch (ValidationException $e) {
                  if (! in_array($this->pickup_time_slot, $slotInfo['slots'], true)) {
                        $this->pickup_time_slot = $slotInfo['default_slot'];
                        $this->dispatch('toast', message: 'Jam ambil disesuaikan dengan waktu terkini, silakan periksa kembali.', type: 'error');
                  }

                  throw $e;
            }

            $this->waGatewayAvailable = $waGateway->isAvailable();
            $this->isPhoneVerified = $otpService->isPhoneTrusted($this->customer_phone);

            $cart = $this->mode === 'express' ? $cartService->getExpressCart() : $cartService->getCart();
            $availability = $this->getPaymentAvailability((float) ($cart['total_amount'] ?? 0), $this->isPhoneVerified);

            if ($this->payment_method === 'cod' && ! $availability['can_cod']) {
                  $msg = $availability['cod_blocked']
                        ? 'Bayar di warung sementara tidak tersedia untuk nomor ini. Silakan pilih QRIS atau Transfer Bank.'
                        : (! $this->isPhoneVerified && $this->waGatewayAvailable
                              ? 'Nominal COD melebihi batas tamu. Verifikasi nomor WA atau pilih Transfer/QRIS.'
                              : 'Metode COD tidak tersedia untuk nominal belanja ini.');
                  $this->dispatch('toast', message: $msg, type: 'error');
                  return false;
            }

            if ($this->payment_method === 'qris' && ! $availability['has_qris']) {
                  $this->dispatch('toast', message: 'Metode QRIS sedang tidak aktif. Silakan pilih metode lain.', type: 'error');
                  return false;
            }

            if ($this->payment_method === 'transfer' && ! $availability['has_transfer']) {
                  $this->dispatch('toast', message: 'Metode Transfer Bank sedang tidak aktif. Silakan pilih metode lain.', type: 'error');
                  return false;
            }

            return true;
      }

      private function getPaymentAvailability(float $totalAmount, bool $isVerified = false): array
      {
            $setting = StoreSetting::current();
            $storeMaxCod = (float) $setting->max_cod_amount;

            // Jika gateway WA aktif dan nomor belum terverifikasi, terapkan batas COD tamu yang lebih aman
            if ($this->waGatewayAvailable && ! $isVerified) {
                  $guestCap = (float) config('whatsapp.unverified_max_cod_amount', 100000);
                  $effectiveMaxCod = $storeMaxCod > 0 ? min($storeMaxCod, $guestCap) : $guestCap;
            } else {
                  $effectiveMaxCod = $storeMaxCod;
            }

            $hasQris = PaymentAccount::where('type', 'qris')
                  ->where('is_active', true)
                  ->whereNotNull('qr_image_path')
                  ->exists();

            $hasTransfer = PaymentAccount::where('type', 'transfer')
                  ->where('is_active', true)
                  ->exists();

            $canCod = ($effectiveMaxCod <= 0 || $totalAmount <= $effectiveMaxCod);

            $codBlocked = app(OrderService::class)->isCodBlockedByNoShow(PhoneNormalizer::toLocal($this->customer_phone));
            if ($codBlocked) {
                  $canCod = false;
            }

            return [
                  'can_cod' => $canCod,
                  'cod_blocked' => $codBlocked,
                  'max_cod' => $effectiveMaxCod,
                  'has_qris' => $hasQris,
                  'has_transfer' => $hasTransfer,
            ];
      }

      public function render(
            CartService $cartService,
            PickupSlotService $slotService,
            WhatsAppGatewayService $waGateway,
            ReverseOtpService $otpService
      ) {
            $this->waGatewayAvailable = $waGateway->isAvailable();
            $this->isPhoneVerified = $this->customer_phone !== '' && $otpService->isPhoneTrusted($this->customer_phone);

            $cart = $this->mode === 'express'
                  ? $cartService->getExpressCart()
                  : $cartService->getCart();

            if (! empty($cart['warnings'])) {
                  $this->cartWarnings = array_unique(array_merge($this->cartWarnings, $cart['warnings']));
            }

            $availability = $this->getPaymentAvailability((float) $cart['total_amount'], $this->isPhoneVerified);

            if (! $availability['can_cod'] && $this->payment_method === 'cod') {
                  $this->payment_method = $availability['has_qris']
                        ? 'qris'
                        : ($availability['has_transfer'] ? 'transfer' : 'cod');
            }

            return view('livewire.checkout', [
                  'cart' => $cart,
                  'slotInfo' => $slotService->getAvailableSlots(),
                  'storeSetting' => StoreSetting::current(),
                  'availability' => $availability,
            ]);
      }
}