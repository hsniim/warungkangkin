<?php

namespace App\Livewire;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class CustomerAccount extends Component
{
      public string $name = '';
      public string $phone = '';
      public string $email = '';

      public string $current_password = '';
      public string $new_password = '';
      public string $new_password_confirmation = '';

      public function mount(): void
      {
            $user = Auth::user();

            if (! $user) {
                  $this->redirectRoute('customer.login', navigate: true);
                  return;
            }

            if ($user->isAdmin()) {
                  $this->redirectRoute('admin.settings', navigate: true);
                  return;
            }

            $this->name = $user->name;
            $this->phone = $user->phone ?? '';
            $this->email = $user->email ?? '';
      }

      public function updateProfile(OrderService $orderService): void
      {
            $user = Auth::user();

            $this->validate([
                  'name' => ['required', 'string', 'min:2', 'max:100'],
                  'phone' => ['required', 'string', 'min:10', 'max:16'],
                  'email' => ['nullable', 'email', 'max:150', 'unique:users,email,' . $user->id],
            ], [
                  'name.required' => 'Nama lengkap wajib diisi.',
                  'phone.required' => 'Nomor WhatsApp wajib diisi.',
                  'email.email' => 'Format alamat email tidak valid.',
                  'email.unique' => 'Email ini sudah digunakan akun lain.',
            ]);

            $normalizedPhone = $orderService->normalizePhone($this->phone);
            if (! preg_match('/^08[0-9]{8,12}$/', $normalizedPhone)) {
                  $this->addError('phone', 'Gunakan nomor WhatsApp Indonesia yang valid (08... atau +628...).');
                  return;
            }

            $phoneExists = User::where('phone', $normalizedPhone)
                  ->where('id', '!=', $user->id)
                  ->exists();

            if ($phoneExists) {
                  $this->addError('phone', 'Nomor WhatsApp ini sudah terdaftar pada akun lain.');
                  return;
            }

            $user->name = trim($this->name);
            $user->phone = $normalizedPhone;
            $user->email = trim($this->email) !== '' ? strtolower(trim($this->email)) : null;
            $user->save();

            // Tautkan pesanan yang menggunakan nomor WA baru jika ada
            Order::where('customer_phone', $normalizedPhone)
                  ->whereNull('user_id')
                  ->update(['user_id' => $user->id]);

            session(['last_customer_phone' => $normalizedPhone]);
            $this->phone = $normalizedPhone;

            $this->dispatch('toast', message: 'Profil akun berhasil diperbarui.', type: 'success');
      }

      public function updatePassword(): void
      {
            $this->validate([
                  'current_password' => ['required', 'string'],
                  'new_password' => ['required', 'string', 'min:6', 'confirmed'],
            ], [
                  'current_password.required' => 'Password lama wajib diisi.',
                  'new_password.required' => 'Password baru wajib diisi.',
                  'new_password.min' => 'Password baru minimal 6 karakter.',
                  'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            ]);

            $user = Auth::user();

            if (! Hash::check($this->current_password, $user->password)) {
                  $this->addError('current_password', 'Password lama tidak sesuai.');
                  return;
            }

            $user->password = Hash::make($this->new_password);
            $user->save();

            $this->reset(['current_password', 'new_password', 'new_password_confirmation']);
            $this->dispatch('toast', message: 'Password akun berhasil diubah.', type: 'success');
      }

      public function render()
      {
            $user = Auth::user();

            $completedOrdersCount = Order::where(function ($q) use ($user) {
                  $q->where('user_id', $user->id);
                  if ($user->phone) {
                        $q->orWhere('customer_phone', $user->phone);
                  }
            })
                  ->where('order_status', 'completed')
                  ->count();

            return view('livewire.customer-account', [
                  'user' => $user,
                  'completedOrdersCount' => $completedOrdersCount,
            ]);
      }
}