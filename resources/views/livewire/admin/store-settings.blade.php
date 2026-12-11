<div class="space-y-4">
    <div>
        <h1 class="font-bold text-lg">Pengaturan Warung</h1>
        <p class="text-xs text-base-content/60">Atur jam operasional, WhatsApp, alamat, dan titik Google Maps</p>
    </div>

    <form wire:submit="save" class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3.5">
        {{-- Saklar Buka/Tutup --}}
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
            <label class="label py-0.5 text-xs font-semibold">Nomor WhatsApp Admin (Konfirmasi) *</label>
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
            Simpan Pengaturan
        </button>
    </form>
</div>