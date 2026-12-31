<?php

namespace App\Livewire\Auth;

use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\Component;

class CustomerLogin extends Component
{
      #[Url(except: '')]
      public string $redirect = '';

      public string $login_id = '';
      public string $password = '';
      public bool $remember = true;

      public function mount(): void
      {
            if (Auth::check()) {
                  $this->redirectAfterAuth();
            }
      }

      public function authenticate(OrderService $orderService): void
      {
            $this->validate([
                  'login_id' => ['required', 'string'],
                  'password' => ['required', 'string'],
            ], [
                  'login_id.required' => 'Masukkan nomor WhatsApp atau email terdaftar.',
                  'password.required' => 'Password wajib diisi.',
            ]);

            $rawInput = trim($this->login_id);
            $isEmail = filter_var($rawInput, FILTER_VALIDATE_EMAIL) !== false;
            $field = $isEmail ? 'email' : 'phone';
            $credentialValue = $isEmail ? strtolower($rawInput) : $orderService->normalizePhone($rawInput);

            $throttleKey = 'cust_login_' . Str::lower($credentialValue) . '|' . request()->ip();
            $ipKey = 'login-ip:' . request()->ip();

            if (RateLimiter::tooManyAttempts($ipKey, (int) config('warung.login_max_failures_per_ip', 20))) {
                  $this->addError('login_id', 'Terlalu banyak percobaan dari alamat ini. Coba lagi beberapa saat lagi.');
                  return;
            }

            if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
                  $seconds = RateLimiter::availableIn($throttleKey);
                  $this->addError('login_id', "Terlalu banyak percobaan gagal. Tunggu {$seconds} detik lagi.");
                  return;
            }

            if (! Auth::attempt([$field => $credentialValue, 'password' => $this->password], $this->remember)) {
                  RateLimiter::hit($throttleKey, 60);
                  RateLimiter::hit($ipKey, 60);
                  $this->addError('login_id', 'Nomor WhatsApp/Email atau password tidak sesuai.');
                  return;
            }

            RateLimiter::clear($throttleKey);
            session()->regenerate();

            if (Auth::user()?->phone) {
                  session(['last_customer_phone' => Auth::user()->phone]);
            }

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
            return view('livewire.auth.customer-login');
      }
}