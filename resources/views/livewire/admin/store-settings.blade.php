<div class="grid grid-cols-1 items-start gap-3 lg:max-w-5xl lg:grid-cols-2 lg:gap-5">
    {{-- Selaraskan label status di header setelah pengaturan tersimpan --}}
    @php $savedOpen = (bool) \App\Models\StoreSetting::current()->is_open; @endphp
    <span wire:key="store-status-{{ (int) $savedOpen }}" x-init="$dispatch('store-status', { open: @js($savedOpen) })" class="hidden"></span>

    {{-- Profil admin: ketuk kartu untuk membuka data diri dan ubah password --}}
    <x-shop.profile-card class="overflow-hidden rounded-2xl border border-base-300 lg:col-span-2" :name="$admin_name" :phone="$admin_phone">
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2 lg:gap-8">
            <form wire:submit="updateAdminProfile" class="space-y-4" novalidate>
                <h2 class="text-[15px] font-extrabold">Data diri</h2>
                <div>
                    <label for="admin_name" class="shop-label">Nama</label>
                    <input id="admin_name" type="text" wire:model="admin_name" class="shop-input">
                    @error('admin_name') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="admin_phone" class="shop-label">Nomor WhatsApp untuk masuk</label>
                    <input id="admin_phone" type="tel" inputmode="tel" wire:model="admin_phone" class="shop-input">
                    @error('admin_phone') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="admin_email" class="shop-label">Email <span class="font-normal text-base-content/50">(opsional)</span></label>
                    <input id="admin_email" type="email" wire:model="admin_email" class="shop-input">
                    @error('admin_email') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>
                <button type="submit" wire:loading.attr="disabled" class="shop-btn shop-btn-primary w-full">Simpan profil</button>
            </form>
            <form wire:submit="updatePassword" class="space-y-4" novalidate x-data="{ show: false }">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-[15px] font-extrabold">Ubah password</h2>
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold">
                        <input type="checkbox" x-model="show" class="checkbox checkbox-primary checkbox-xs"> Tampilkan
                    </label>
                </div>
                <div>
                    <label for="current_password" class="shop-label">Password lama</label>
                    <input id="current_password" type="password" :type="show ? 'text' : 'password'" autocomplete="current-password" wire:model="current_password" class="shop-input">
                    @error('current_password') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="new_password" class="shop-label">Password baru</label>
                    <input id="new_password" type="password" :type="show ? 'text' : 'password'" autocomplete="new-password" wire:model="new_password" placeholder="Minimal 6 karakter" class="shop-input">
                    @error('new_password') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="new_password_confirmation" class="shop-label">Ulangi password baru</label>
                    <input id="new_password_confirmation" type="password" :type="show ? 'text' : 'password'" autocomplete="new-password" wire:model="new_password_confirmation" class="shop-input">
                </div>
                <button type="submit" wire:loading.attr="disabled" class="shop-btn shop-btn-outline w-full">Perbarui password</button>
            </form>
        </div>
    </x-shop.profile-card>

    {{-- Operasional --}}
    <form wire:submit="save" class="shop-card space-y-4" novalidate>
        <label class="flex cursor-pointer items-center justify-between gap-3 rounded-2xl bg-base-200 p-3.5" x-data="{ on: @js($is_open) }">
            <span>
                <span class="block text-sm font-extrabold" x-text="on ? 'Warung buka' : 'Warung tutup sementara'">{{ $is_open ? 'Warung buka' : 'Warung tutup sementara' }}</span>
                <span class="block text-xs text-base-content/55">Berlaku setelah pengaturan disimpan</span>
            </span>
            <input type="checkbox" wire:model="is_open" x-model="on" class="toggle toggle-primary toggle-lg">
        </label>

        <h2 class="shop-title">Informasi warung</h2>

        <div>
            <label for="store_name" class="shop-label">Nama warung</label>
            <input id="store_name" type="text" wire:model="store_name" class="shop-input">
            @error('store_name') <p class="shop-error" data-error>{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-2 gap-2.5">
            <div>
                <label for="open_time" class="shop-label">Jam buka</label>
                <input id="open_time" type="time" wire:model="open_time" class="shop-input">
                @error('open_time') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="close_time" class="shop-label">Jam tutup</label>
                <input id="close_time" type="time" wire:model="close_time" class="shop-input">
                @error('close_time') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="prep_minutes" class="shop-label">Lama mengemas (menit)</label>
            <input id="prep_minutes" type="number" inputmode="numeric" wire:model="prep_minutes" min="5" max="180" class="shop-input">
            @error('prep_minutes') <p class="shop-error" data-error>{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="max_cod_amount" class="shop-label">Batas bayar tunai / COD (Rp)</label>
            <input id="max_cod_amount" type="number" inputmode="numeric" wire:model="max_cod_amount" min="0" step="10000" class="shop-input">
            <p class="mt-1.5 text-xs text-base-content/55">Di atas nominal ini pembeli harus pakai QRIS atau transfer. Isi 0 jika tanpa batas.</p>
            @error('max_cod_amount') <p class="shop-error" data-error>{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="whatsapp_number" class="shop-label">Nomor WhatsApp warung</label>
            <input id="whatsapp_number" type="tel" inputmode="tel" wire:model="whatsapp_number" placeholder="081234567890" class="shop-input">
            @error('whatsapp_number') <p class="shop-error" data-error>{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="address" class="shop-label">Alamat dan patokan</label>
            <textarea id="address" wire:model="address" rows="3" placeholder="Contoh: Jl. Melati No. 12, samping pos ronda" class="shop-input"></textarea>
            @error('address') <p class="shop-error" data-error>{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="maps_url" class="shop-label">Tautan Google Maps <span class="font-normal text-base-content/50">(opsional)</span></label>
            <input id="maps_url" type="url" wire:model="maps_url" placeholder="https://maps.app.goo.gl/..." class="shop-input">
            @error('maps_url') <p class="shop-error" data-error>{{ $message }}</p> @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled" class="shop-btn shop-btn-primary w-full">Simpan pengaturan warung</button>
    </form>
</div>