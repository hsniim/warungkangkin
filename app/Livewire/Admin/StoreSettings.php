<?php

namespace App\Livewire\Admin;

use App\Models\StoreSetting;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class StoreSettings extends Component
{
    public string $store_name = '';
    public bool $is_open = true;
    public string $open_time = '05:00';
    public string $close_time = '21:00';
    public int $prep_minutes = 30;
    public string $whatsapp_number = '';
    public string $address = '';
    public string $maps_url = '';

    public function mount(): void
    {
        $setting = StoreSetting::current();

        $this->store_name = $setting->store_name;
        $this->is_open = $setting->is_open;
        $this->open_time = $setting->open_time;
        $this->close_time = $setting->close_time;
        $this->prep_minutes = (int) $setting->prep_minutes;
        $this->whatsapp_number = $setting->whatsapp_number;
        $this->address = $setting->address ?? '';
        $this->maps_url = $setting->maps_url ?? '';
    }

    public function save(): void
    {
        $validated = $this->validate([
            'store_name' => ['required', 'string', 'min:2', 'max:100'],
            'is_open' => ['boolean'],
            'open_time' => ['required', 'date_format:H:i'],
            'close_time' => ['required', 'date_format:H:i', 'after:open_time'],
            'prep_minutes' => ['required', 'integer', 'min:5', 'max:180'],
            'whatsapp_number' => ['required', 'string', 'min:9', 'max:20'],
            'address' => ['required', 'string', 'max:500'],
            'maps_url' => ['nullable', 'url', 'max:255'],
        ], [
            'close_time.after' => 'Jam tutup harus lebih malam dari jam buka.',
            'maps_url.url' => 'Link Google Maps harus berupa URL valid (diawali https://).',
        ]);

        $setting = StoreSetting::first();
        if ($setting) {
            $setting->update([
                ...$validated,
                'maps_url' => ! empty($validated['maps_url']) ? trim($validated['maps_url']) : null,
            ]);
            StoreSetting::clearCache();
        }

        $this->dispatch('toast', message: 'Pengaturan Warung Kangkin berhasil disimpan.', type: 'success');
    }

    public function render()
    {
        return view('livewire.admin.store-settings');
    }
}