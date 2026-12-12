<div class="space-y-4">
    <div>
        <h1 class="font-bold text-lg">Pengaturan Warung & Akun</h1>
        <p class="text-xs text-base-content/60">Atur operasional warung, batas COD, serta data akun admin</p>
    </div>

    {{-- 1. Pengaturan Operasional Warung --}}
    <form wire:submit="save" class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3.5">
        <h2 class="font-bold text-sm">1. Operasional & Batas Transaksi</h2>

        <label class="flex items-center justify-between p-3 rounded-xl bg-base-200/60 cursor-pointer">
            <div>
                <p class="font-bold text-sm">Status Operasional Warung</p>
                <p class="text-xs text-base-content/60">Matikan jika warung sedang tutup mendadak hari ini</p>
            </div>
            <input type="checkbox" wire:model="is_open" class="toggle toggle-primary" />
        </label>

        <div>
            <label class="label py-0.5 text-xs font-semibold">Nama Warung *</label>
            <input type="text" wire:model="store_name" class="input input-bordered input-sm w-full rounded-xl" />
            @error('store_name') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-3 gap-2">
            <div>
                <label class="label py-0.5 text-xs font-semibold">Jam Buka *</label>
                <input type="time" wire:model="open_time" class="input input-bordered input-sm w-full rounded-xl" />
            </div>

            <div>
                <label class="label py-0.5 text-xs font-semibold">Jam Tutup *</label>
                <input type="time" wire:model="close_time" class="input input-bordered input-sm w-full rounded-xl" />
            </div>

            <div>
                <label class="label py-0.5 text-xs font-semibold">Jeda Kemas (mnt)</label>
                <input type="number" wire:model="prep_minutes" min="5" max="180" class="input input-bordered input-sm w-full rounded-xl" />
            </div>
        </div>
        @error('close_time') <p class="text-error text-xs">{{ $message }}</p> @enderror

        <div>
            <label class="label py-0.5 text-xs font-semibold">Batas Maksimal Bayar di Tempat / COD (Rp) *</label>
            <input type="number" wire:model="max_cod_amount" min="0" step="10000" class="input input-bordered input-sm w-full rounded-xl" />
            <p class="text-[11px] text-base-content/60 mt-1">
                Belanja di atas nominal ini otomatis diarahkan ke QRIS / Transfer Bank (isi 0 jika tanpa batas).
            </p>
            @error('max_cod_amount') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="label py-0.5 text-xs font-semibold">Nomor WhatsApp Admin (Konfirmasi Pelanggan) *</label>
            <input type="tel" wire:model="whatsapp_number" placeholder="081234567890" class="input input-bordered input-sm w-full rounded-xl" />
            @error('whatsapp_number') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="label py-0.5 text-xs font-semibold">Alamat Lengkap & Patokan Warung *</label>
            <textarea wire:model="address" rows="2" placeholder="Contoh: Jl. Melati No. 12 (Samping Pos Ronda)" class="textarea textarea-bordered textarea-sm w-full rounded-xl"></textarea>
            @error('address') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="label py-0.5 text-xs font-semibold">Tautan Google Maps (Opsional)</label>
            <input type="url" wire:model="maps_url" placeholder="https://maps.app.goo.gl/..." class="input input-bordered input-sm w-full rounded-xl" />
            @error('maps_url') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary btn-sm w-full rounded-xl font-bold">
            Simpan Pengaturan Warung
        </button>
    </form>

    {{-- 2. Edit Profil Akun Admin --}}
    <form wire:submit="updateAdminProfile" class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
        <div>
            <h2 class="font-bold text-sm">2. Data Profil Akun Admin</h2>
            <p class="text-xs text-base-content/60">Ubah nama, nomor WhatsApp login, atau email admin</p>
        </div>

        <div>
            <label class="label py-0.5 text-xs font-semibold">Nama Pemilik / Admin *</label>
            <input type="text" wire:model="admin_name" class="input input-bordered input-sm w-full rounded-xl" />
            @error('admin_name') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div>
                <label class="label py-0.5 text-xs font-semibold">No. WhatsApp Login *</label>
                <input type="tel" wire:model="admin_phone" class="input input-bordered input-sm w-full rounded-xl" />
                @error('admin_phone') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label py-0.5 text-xs font-semibold">Email Login (Opsional)</label>
                <input type="email" wire:model="admin_email" placeholder="admin@warungkangkin.id" class="input input-bordered input-sm w-full rounded-xl" />
                @error('admin_email') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
            </div>
        </div>

        <button type="submit" wire:loading.attr="disabled" class="btn btn-outline btn-primary btn-sm w-full rounded-xl font-bold">
            Simpan Profil Admin
        </button>
    </form>

    {{-- 3. Ganti Password Akun Admin --}}
    <form wire:submit="updatePassword" class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
        <div>
            <h2 class="font-bold text-sm">3. Ubah Password Admin</h2>
            <p class="text-xs text-base-content/60">Ubah password secara berkala demi keamanan data warung</p>
        </div>

        <div>
            <label class="label py-0.5 text-xs font-semibold">Password Lama *</label>
            <input type="password" wire:model="current_password" class="input input-bordered input-sm w-full rounded-xl" />
            @error('current_password') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div>
                <label class="label py-0.5 text-xs font-semibold">Password Baru *</label>
                <input type="password" wire:model="new_password" placeholder="Minimal 6 karakter" class="input input-bordered input-sm w-full rounded-xl" />
                @error('new_password') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label py-0.5 text-xs font-semibold">Ulangi Password Baru *</label>
                <input type="password" wire:model="new_password_confirmation" class="input input-bordered input-sm w-full rounded-xl" />
            </div>
        </div>

        <button type="submit" wire:loading.attr="disabled" class="btn btn-outline btn-neutral btn-sm w-full rounded-xl font-bold">
            Perbarui Password Admin
        </button>
    </form>
</div>