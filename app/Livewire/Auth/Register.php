<?php

namespace App\Livewire\Auth;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Url;
use Livewire\Component;

class Register extends Component
{
      #[Url(except: '')]
      public string $redirect = '';

      public string $name = '';
      public string $phone = '';
      public string $email = '';
      public string $password = '';
      public string $password_confirmation = '';

      public function mount(): void
      {
            if (Auth::check()) {
                  $this->redirectAfterAuth();
            }
      }

      public function register(OrderService $orderService): void
      {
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
            $user->save();

            // Tautkan otomatis seluruh riwayat pesanan lama dengan nomor WA yang sama
            Order::where('customer_phone', $normalizedPhone)
                  ->whereNull('user_id')
                  ->update(['user_id' => $user->id]);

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