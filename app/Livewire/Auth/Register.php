<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\WithPhoneVerification;
use App\Models\User;
use App\Services\OrderService;
use App\Services\ReverseOtpService;
use App\Services\WhatsAppGatewayService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Url;
use Livewire\Component;

class Register extends Component
{
      use WithPhoneVerification;

      #[Url(except: '')]
      public string $redirect = '';

      public string $name = '';
      public string $phone = '';
      public string $email = '';
      public string $password = '';
      public string $password_confirmation = '';

      public bool $phoneVerified = false;

      protected function verificationPurpose(): string
      {
            return 'register';
      }

      protected function afterPhoneVerified(string $localPhone): void
      {
            $this->phone = $localPhone;
            $this->phoneVerified = true;
      }

      public function updatedPhone(): void
      {
            $this->phoneVerified = false;
      }

      public function mount(WhatsAppGatewayService $waGateway): void
      {
            $this->waGatewayAvailable = $waGateway->isAvailable();

            if (Auth::check()) {
                  $this->redirectAfterAuth();
            }
      }

      public function register(OrderService $orderService, ReverseOtpService $otpService, WhatsAppGatewayService $waGateway): void
      {
            $this->waGatewayAvailable = $waGateway->isAvailable();

            // Batasi pendaftaran massal dari satu alamat IP
            $rateKey = 'register:' . request()->ip();
            $maxAttempts = max(1, (int) config('warung.register_max_attempts_per_hour', 10));
            if (RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
                  $minutes = (int) ceil(RateLimiter::availableIn($rateKey) / 60);
                  $this->addError('phone', "Terlalu banyak percobaan daftar. Coba lagi sekitar {$minutes} menit lagi.");
                  return;
            }
            RateLimiter::hit($rateKey, 3600);

            $this->validate([
                  'name' => ['required', 'string', 'min:2', 'max:100'],
                  'phone' => ['required', 'string', 'min:10', 'max:16'],
                  'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
                  'password' => ['required', 'string', 'min:6', 'confirmed'],
            ], [
                  'name.required' => 'Nama lengkap wajib diisi.',
                  'phone.required' => 'Nomor WhatsApp wajib diisi.',
                  'phone.min' => 'Nomor WhatsApp minimal 10 digit.',
                  'email.email' => 'Format alamat email tidak valid.',
                  'email.unique' => 'Email ini sudah terdaftar.',
                  'password.required' => 'Password wajib diisi.',
                  'password.min' => 'Password minimal 6 karakter.',
                  'password.confirmed' => 'Konfirmasi password tidak cocok.',
            ]);

            $normalizedPhone = $orderService->normalizePhone($this->phone);

            if (! preg_match('/^08[0-9]{8,12}$/', $normalizedPhone)) {
                  $this->addError('phone', 'Gunakan nomor WhatsApp Indonesia yang valid (diawali 08 atau +628).');
                  return;
            }

            // Saat layanan verifikasi aktif, nomor wajib dibuktikan milik pendaftar (mencegah mengaku nomor orang lain)
            $isVerified = $otpService->isPhoneTrusted($normalizedPhone);
            if ($this->waGatewayAvailable && ! $isVerified) {
                  $this->addError('phone', 'Verifikasi nomor WhatsApp dulu lewat tombol di bawah isian nomor.');
                  return;
            }

            if (User::where('phone', $normalizedPhone)->exists()) {
                  $this->addError('phone', 'Nomor WhatsApp ini sudah terdaftar. Silakan langsung masuk.');
                  return;
            }

            $user = new User();
            $user->name = trim($this->name);
            $user->phone = $normalizedPhone;
            $user->email = trim($this->email) !== '' ? strtolower(trim($this->email)) : null;
            $user->password = Hash::make($this->password);
            $user->role = 'customer';
            $user->phone_verified_at = $isVerified ? now() : null;
            $user->save();

            Auth::login($user, true);
            session()->regenerate();
            session(['last_customer_phone' => $normalizedPhone]);

            $this->dispatch('toast', message: 'Akun berhasil dibuat! Selamat berbelanja.', type: 'success');
            $this->redirectAfterAuth();
      }

      private function redirectAfterAuth(): void
      {
            if (Auth::user()?->isAdmin()) {
                  $this->redirectRoute('admin.orders', navigate: true);
                  return;
            }

            $target = match ($this->redirect) {
                  'checkout' => 'checkout',
                  'orders' => 'orders.index',
                  'account' => 'customer.account',
                  default => 'home',
            };

            $this->redirectRoute($target, navigate: true);
      }

      public function render()
      {
            return view('livewire.auth.register');
      }
}