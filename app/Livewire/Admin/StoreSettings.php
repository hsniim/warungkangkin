<?php

namespace App\Livewire\Admin;

use App\Models\StoreSetting;
use App\Services\OrderService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class StoreSettings extends Component
{
    public string $store_name = '';
    public bool $is_open = true;
    public string $open_time = '05:00';
    public string $close_time = '21:00';
    public int|string $prep_minutes = 30;
    public int|string $max_cod_amount = 300000;
    public string $whatsapp_number = '';
    public string $address = '';
    public string $maps_url = '';

    // Form Profil Akun Admin
    public string $admin_name = '';
    public string $admin_phone = '';
    public string $admin_email = '';

    // Form Ganti Password Admin
    public string $current_password = '';
    public string $new_password = '';
    public string $new_password_confirmation = '';

    public function mount(): void
    {
        $setting = StoreSetting::current();

        $this->store_name = $setting->store_name;
        $this->is_open = $setting->is_open;
        $this->open_time = $setting->open_time;
        $this->close_time = $setting->close_time;
        $this->prep_minutes = (int) $setting->prep_minutes;
        $this->max_cod_amount = (int) $setting->max_cod_amount;
        $this->whatsapp_number = $setting->whatsapp_number;
        $this->address = $setting->address ?? '';
        $this->maps_url = $setting->maps_url ?? '';

        $admin = Auth::user();
        if ($admin) {
            $this->admin_name = $admin->name;
            $this->admin_phone = $admin->phone ?? '';
            $this->admin_email = $admin->email ?? '';
        }
    }

    public function save(): void
    {
        $validated = $this->validate([
            'store_name' => ['required', 'string', 'min:2', 'max:100'],
            'is_open' => ['boolean'],
            'open_time' => ['required', 'date_format:H:i'],
            'close_time' => ['required', 'date_format:H:i', 'after:open_time'],
            'prep_minutes' => ['required', 'integer', 'min:5', 'max:180'],
            'max_cod_amount' => ['required', 'numeric', 'min:0'],
            'whatsapp_number' => ['required', 'string', 'min:10', 'max:20'],
            'address' => ['required', 'string', 'max:500'],
            'maps_url' => ['nullable', 'url', 'max:255'],
        ], [
            'close_time.after' => 'Jam tutup harus lebih malam dari jam buka.',
            'maps_url.url' => 'Link Google Maps harus berupa URL valid (diawali https://).',
        ]);

        $setting = StoreSetting::first();
        if ($setting) {
            $old = $setting->only(array_keys(collect($validated)->except('maps_url')->all()));
            $setting->update([
                ...$validated,
                'maps_url' => ! empty($validated['maps_url']) ? trim($validated['maps_url']) : null,
            ]);

            $changed = collect($validated)->filter(fn($v, $k) => array_key_exists($k, $old) && (string) $old[$k] !== (string) $v);
            if ($changed->isNotEmpty()) {
                \App\Models\AdminAuditLog::record('settings.updated', $setting, $changed->map(fn($v, $k) => $old[$k])->all(), $changed->all());
            }
        }

        $this->dispatch('toast', message: 'Pengaturan Warung Kangkin berhasil disimpan.', type: 'success');
    }

    public function updateAdminProfile(OrderService $orderService): void
    {
        $admin = Auth::user();

        $this->validate([
            'admin_name' => ['required', 'string', 'min:2', 'max:100'],
            'admin_phone' => ['required', 'string', 'min:10', 'max:16'],
            'admin_email' => ['nullable', 'email', 'max:150', 'unique:users,email,' . $admin->id],
        ], [
            'admin_name.required' => 'Nama admin wajib diisi.',
            'admin_phone.required' => 'Nomor WhatsApp admin wajib diisi.',
            'admin_email.email' => 'Format email tidak valid.',
            'admin_email.unique' => 'Email ini sudah digunakan akun lain.',
        ]);

        $normalizedPhone = $orderService->normalizePhone($this->admin_phone);
        if (! preg_match('/^08[0-9]{8,12}$/', $normalizedPhone)) {
            $this->addError('admin_phone', 'Gunakan nomor WhatsApp Indonesia yang valid (08... atau +628...).');
            return;
        }

        $phoneTaken = \App\Models\User::where('phone', $normalizedPhone)
            ->where('id', '!=', $admin->id)
            ->exists();

        if ($phoneTaken) {
            $this->addError('admin_phone', 'Nomor WhatsApp ini sudah terdaftar pada akun lain.');
            return;
        }

        $admin->name = trim($this->admin_name);
        $admin->phone = $normalizedPhone;
        $admin->email = trim($this->admin_email) !== '' ? strtolower(trim($this->admin_email)) : null;
        $admin->save();
        \App\Models\AdminAuditLog::record('admin.profile_updated', $admin);

        $this->admin_phone = $normalizedPhone;
        $this->dispatch('toast', message: 'Profil akun admin berhasil diperbarui.', type: 'success');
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

        if (! $user || ! Hash::check($this->current_password, $user->password)) {
            $this->addError('current_password', 'Password lama tidak sesuai.');
            return;
        }

        $user->update([
            'password' => Hash::make($this->new_password),
        ]);
        \App\Models\AdminAuditLog::record('admin.password_changed', $user);

        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);
        $this->dispatch('toast', message: 'Password akun admin berhasil diperbarui.', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.store-settings');
    }
}