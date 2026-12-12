<?php

namespace App\Livewire;

use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class CustomerAccount extends Component
{
      public string $name = '';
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
            $this->email = $user->email ?? '';
      }

      public function updateProfile(): void
      {
            $user = Auth::user();

            $this->validate([
                  'name' => ['required', 'string', 'min:2', 'max:100'],
                  'email' => ['nullable', 'email', 'max:150', 'unique:users,email,' . $user->id],
            ], [
                  'name.required' => 'Nama lengkap wajib diisi.',
                  'email.email' => 'Format alamat email tidak valid.',
                  'email.unique' => 'Email ini sudah digunakan akun lain.',
            ]);

            $user->name = trim($this->name);
            $user->email = trim($this->email) !== '' ? strtolower(trim($this->email)) : null;
            $user->save();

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