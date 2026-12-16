<?php

namespace App\Livewire\Admin;

use App\Models\AdminAuditLog;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class CustomerManager extends Component
{
      use WithPagination;

      public string $search = '';

      // Form Modal Create / Edit Pelanggan
      public bool $showFormModal = false;
      public ?int $editingCustomerId = null;
      public string $name = '';
      public string $phone = '';
      public string $email = '';
      public string $password = '';

      // Modal Konfirmasi Hapus Akun Pelanggan
      public ?int $deletingCustomerId = null;
      public string $deletingCustomerName = '';

      public function updatedSearch(): void
      {
            $this->resetPage();
      }

      public function openCreateModal(): void
      {
            $this->resetValidation();
            $this->editingCustomerId = null;
            $this->name = '';
            $this->phone = '';
            $this->email = '';
            $this->password = '';
            $this->showFormModal = true;
      }

      public function openEditModal(int $customerId): void
      {
            $this->resetValidation();
            $customer = User::where('role', 'customer')->findOrFail($customerId);

            $this->editingCustomerId = $customer->id;
            $this->name = $customer->name;
            $this->phone = $customer->phone ?? '';
            $this->email = str_ends_with((string) $customer->email, '@warungkangkin.local') ? '' : ($customer->email ?? '');
            $this->password = '';
            $this->showFormModal = true;
      }

      public function saveCustomer(OrderService $orderService): void
      {
            $normalizedPhone = $orderService->normalizePhone($this->phone);
            $this->phone = $normalizedPhone;

            $rules = [
                  'name' => ['required', 'string', 'min:2', 'max:100'],
                  'phone' => [
                        'required',
                        'string',
                        'min:10',
                        'max:16',
                        Rule::unique('users', 'phone')->ignore($this->editingCustomerId),
                  ],
                  'email' => [
                        'nullable',
                        'email',
                        'max:150',
                        Rule::unique('users', 'email')->ignore($this->editingCustomerId),
                  ],
                  'password' => $this->editingCustomerId
                        ? ['nullable', 'string', 'min:6']
                        : ['required', 'string', 'min:6'],
            ];

            $this->validate($rules, [
                  'name.required' => 'Nama pelanggan wajib diisi.',
                  'phone.required' => 'Nomor WhatsApp wajib diisi.',
                  'phone.unique' => 'Nomor WhatsApp ini sudah terdaftar di akun lain.',
                  'email.unique' => 'Email ini sudah dipakai akun lain.',
                  'password.required' => 'Password wajib diisi untuk akun baru (minimal 6 karakter).',
                  'password.min' => 'Password minimal 6 karakter.',
            ]);

            $finalEmail = trim($this->email) !== ''
                  ? trim($this->email)
                  : 'wa_' . $normalizedPhone . '@warungkangkin.local';

            if ($this->editingCustomerId) {
                  $customer = User::where('role', 'customer')->findOrFail($this->editingCustomerId);
                  $oldValues = [
                        'name' => $customer->name,
                        'phone' => $customer->phone,
                        'email' => $customer->email,
                  ];

                  $payload = [
                        'name' => trim($this->name),
                        'phone' => $normalizedPhone,
                        'email' => $finalEmail,
                  ];

                  // Reset status verifikasi jika nomor HP diganti ke nomor baru
                  if ($customer->phone !== $normalizedPhone) {
                        $payload['phone_verified_at'] = null;
                  }

                  if (trim($this->password) !== '') {
                        $payload['password'] = Hash::make($this->password);
                  }

                  $customer->update($payload);

                  AdminAuditLog::record(
                        'customer.updated',
                        $customer,
                        $oldValues,
                        [
                              'name' => $payload['name'],
                              'phone' => $payload['phone'],
                              'email' => $payload['email'],
                        ]
                  );

                  $msg = 'Data akun pelanggan berhasil diperbarui.';
            } else {
                  $customer = User::create([
                        'name' => trim($this->name),
                        'phone' => $normalizedPhone,
                        'email' => $finalEmail,
                        'password' => Hash::make($this->password),
                        'role' => 'customer',
                  ]);

                  AdminAuditLog::record(
                        'customer.created',
                        $customer,
                        [],
                        [
                              'name' => $customer->name,
                              'phone' => $customer->phone,
                        ]
                  );

                  $msg = 'Akun pelanggan baru berhasil dibuat.';
            }

            $this->showFormModal = false;
            $this->dispatch('toast', message: $msg, type: 'success');
      }

      public function verifyCustomerPhone(int $userId): void
      {
            $customer = User::where('role', 'customer')->findOrFail($userId);

            if ($customer->phone_verified_at !== null) {
                  $this->dispatch('toast', message: 'Nomor pelanggan ini sudah terverifikasi sebelumnya.', type: 'info');
                  return;
            }

            $verifiedAt = now();
            $customer->update([
                  'phone_verified_at' => $verifiedAt,
            ]);

            if ($customer->phone) {
                  $localPhone = PhoneNormalizer::toLocal($customer->phone);
                  if ($localPhone !== '') {
                        Cache::put("wa_verified_phone:{$localPhone}", true, now()->addHours(24));
                  }
            }

            AdminAuditLog::record(
                  'customer.phone_verified_manual',
                  $customer,
                  ['phone_verified_at' => null],
                  ['phone_verified_at' => $verifiedAt->toIso8601String()]
            );

            $this->dispatch('toast', message: "Nomor {$customer->phone} berhasil diverifikasi secara manual.", type: 'success');
      }

      public function confirmDeleteCustomer(int $customerId): void
      {
            $customer = User::where('role', 'customer')->findOrFail($customerId);
            $this->deletingCustomerId = $customer->id;
            $this->deletingCustomerName = $customer->name . ' (' . ($customer->phone ?? '-') . ')';
      }

      public function deleteCustomer(): void
      {
            if (! $this->deletingCustomerId) {
                  return;
            }

            DB::transaction(function () {
                  $customer = User::where('role', 'customer')->findOrFail($this->deletingCustomerId);

                  AdminAuditLog::record(
                        'customer.deleted',
                        $customer,
                        [
                              'name' => $customer->name,
                              'phone' => $customer->phone,
                        ],
                        []
                  );

                  // Lepaskan relasi user_id agar riwayat nota & laporan keuangan tetap utuh
                  Order::where('user_id', $customer->id)->update(['user_id' => null]);

                  $customer->delete();
            });

            $this->deletingCustomerId = null;
            $this->deletingCustomerName = '';
            $this->dispatch('toast', message: 'Akun pelanggan dihapus. Riwayat nota tetap tersimpan aman.', type: 'success');
      }

      public function render()
      {
            $customers = User::where('role', 'customer')
                  ->withCount(['orders as completed_orders_count' => fn($q) => $q->where('order_status', 'completed')])
                  ->withSum(['orders as completed_total_spent' => fn($q) => $q->where('order_status', 'completed')], 'total_amount')
                  ->when(trim($this->search) !== '', function ($q) {
                        $term = '%' . trim($this->search) . '%';
                        $q->where(fn($sub) => $sub->where('name', 'like', $term)
                              ->orWhere('phone', 'like', $term)
                              ->orWhere('email', 'like', $term));
                  })
                  ->latest()
                  ->paginate(15);

            return view('livewire.admin.customer-manager', [
                  'customers' => $customers,
            ]);
      }
}