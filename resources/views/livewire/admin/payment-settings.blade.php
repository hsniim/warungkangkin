<div class="grid grid-cols-1 items-start gap-3 lg:max-w-5xl lg:grid-cols-2 lg:gap-5">
    {{-- QRIS --}}
    <section class="shop-card space-y-4" x-data="{ on: @js($qrisActive) }">
        <div class="flex items-center justify-between gap-3">
            <h2 class="shop-title">QRIS</h2>
            <label class="flex cursor-pointer items-center gap-2 text-[13px] font-semibold">
                <span x-text="on ? 'Aktif' : 'Nonaktif'">{{ $qrisActive ? 'Aktif' : 'Nonaktif' }}</span>
                <input type="checkbox" wire:model="qrisActive" x-model="on" class="toggle toggle-primary">
            </label>
        </div>

        <form
            wire:submit="saveQris" novalidate
            x-data="{
                compressing: false,
                async handleQrisFile(event) {
                    const rawFile = event.target.files[0];
                    event.target.value = '';
                    if (!rawFile) return;
                    this.compressing = true;
                    const compressed = await window.warungCompressImage(rawFile, 1200, 0.85);
                    $wire.upload('qrisImage', compressed, () => {
                        this.compressing = false;
                    }, () => {
                        this.compressing = false;
                    });
                }
            }"
            class="space-y-4"
        >
            @if ($qrisImage || $qrisAccount?->qr_image_path)
                <div wire:key="qris-preview-{{ $qrisImage ? 'new' : 'saved' }}" class="flex flex-col items-center gap-2.5 rounded-2xl border-2 border-dashed border-base-content/20 p-4 text-center">
                    <div class="relative">
                        <button type="button" data-zoom data-zoom-title="{{ $qrisImage ? 'QRIS baru (belum disimpan)' : 'QRIS saat ini' }}" class="block cursor-zoom-in" aria-label="Perbesar QRIS">
                            <img src="{{ $qrisImage ? $qrisImage->temporaryUrl() : '/storage/' . ltrim($qrisAccount->qr_image_path, '/') }}" alt="QRIS" class="max-h-56 bg-white object-contain">
                        </button>
                        @if ($qrisImage)
                            <button type="button" wire:click="$set('qrisImage', null)" class="absolute -right-2 -top-2 grid size-7 cursor-pointer place-items-center rounded-full bg-neutral text-neutral-content" aria-label="Batalkan gambar baru">
                                <x-shop.icon name="x" class="size-3.5" />
                            </button>
                        @endif
                    </div>
                    @if ($qrisImage)
                        <span class="text-xs font-semibold text-info">Belum disimpan</span>
                    @endif
                    <label class="shop-btn shop-btn-quiet shop-btn-sm has-focus-visible:outline-2 has-focus-visible:outline-accent">
                        <x-shop.icon name="camera" class="size-4" /> Ganti gambar
                        <input type="file" x-on:change="handleQrisFile($event)" accept="image/*" class="sr-only">
                    </label>
                </div>
            @else
                <label wire:key="qris-picker" class="flex cursor-pointer flex-col items-center gap-2 rounded-2xl border-2 border-dashed border-base-content/20 p-4 text-center has-focus-visible:border-accent">
                    <x-shop.icon name="qr" class="size-10 text-primary" />
                    <span class="text-[13px] font-bold">Pilih gambar QRIS</span>
                    <span class="text-xs text-base-content/55">QRIS baru tampil ke pembeli setelah disimpan</span>
                    <input type="file" x-on:change="handleQrisFile($event)" accept="image/*" class="sr-only">
                </label>
            @endif
            <p x-cloak x-show="compressing" class="text-xs text-info">Mengoptimalkan gambar...</p>
            @error('qrisImage') <p class="shop-error" data-error>{{ $message }}</p> @enderror

            <div>
                <label for="qrisHolder" class="shop-label">Nama merchant / pemilik</label>
                <input id="qrisHolder" type="text" wire:model="qrisHolder" class="shop-input">
                @error('qrisHolder') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled" x-bind:disabled="compressing" class="shop-btn shop-btn-primary w-full">Simpan QRIS</button>
        </form>
    </section>

    {{-- Rekening bank --}}
    <section class="shop-card space-y-3">
        <h2 class="shop-title">Rekening transfer</h2>

        @forelse ($bankAccounts as $bank)
            <div wire:key="bank-{{ $bank->id }}" class="rounded-2xl border border-base-300 p-3">
                @if ($editingBankId === $bank->id)
                    <form wire:submit="updateBankAccount" novalidate class="space-y-2.5">
                        <input type="text" wire:model="editBankName" placeholder="Nama bank" aria-label="Nama bank" class="shop-input">
                        <input type="text" inputmode="numeric" wire:model="editAccountNumber" placeholder="Nomor rekening" aria-label="Nomor rekening" class="shop-input">
                        <input type="text" wire:model="editAccountHolder" placeholder="Atas nama" aria-label="Atas nama" class="shop-input">
                        @foreach (['editBankName', 'editAccountNumber', 'editAccountHolder'] as $field)
                            @error($field) <p class="shop-error" data-error>{{ $message }}</p> @enderror
                        @endforeach
                        <div class="flex gap-2">
                            <button type="button" wire:click="cancelEditBank" class="shop-btn shop-btn-quiet shop-btn-sm flex-1">Batal</button>
                            <button type="submit" class="shop-btn shop-btn-primary shop-btn-sm flex-1">Simpan</button>
                        </div>
                    </form>
                @else
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-bold">{{ $bank->provider_name }}</p>
                            <p class="text-lg font-extrabold tabular-nums tracking-wide">{{ $bank->account_number }}</p>
                            <p class="text-xs text-base-content/55">a.n. {{ $bank->account_holder }}</p>
                        </div>
                        <label class="flex cursor-pointer flex-col items-end gap-1 text-[11px] font-semibold">
                            <input type="checkbox" wire:click="toggleAccount({{ $bank->id }})" @checked($bank->is_active) class="toggle toggle-primary toggle-sm">
                            {{ $bank->is_active ? 'Aktif' : 'Nonaktif' }}
                        </label>
                    </div>
                    <div class="mt-2 flex gap-2">
                        <button type="button" wire:click="startEditBank({{ $bank->id }})" class="shop-btn shop-btn-quiet shop-btn-sm flex-1">
                            <x-shop.icon name="edit" class="size-4" /> Ubah
                        </button>
                        <button type="button" x-on:click="$store.dialog.ask({ title: 'Hapus rekening?', text: @js($bank->provider_name . ' ' . $bank->account_number . ' tidak akan bisa dipilih pembeli lagi.'), ok: 'Ya, hapus', danger: true, action: () => $wire.deleteBankAccount({{ $bank->id }}) })" class="shop-btn shop-btn-sm text-error">Hapus</button>
                    </div>

                @endif
            </div>
        @empty
            <p class="text-[13px] text-base-content/55">Belum ada rekening. Tambahkan agar pembeli bisa bayar lewat transfer.</p>
        @endforelse

        <form wire:submit="addBankAccount" novalidate class="space-y-2.5 border-t border-base-300 pt-3">
            <p class="text-[13px] font-bold">Tambah rekening</p>
            <input type="text" wire:model="bankName" placeholder="Bank, misal BCA" aria-label="Nama bank" class="shop-input">
            @error('bankName') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            <input type="text" inputmode="numeric" wire:model="accountNumber" placeholder="Nomor rekening" aria-label="Nomor rekening" class="shop-input">
            @error('accountNumber') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            <input type="text" wire:model="accountHolder" placeholder="Nama pemilik rekening" aria-label="Nama pemilik rekening" class="shop-input">
            @error('accountHolder') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            <button type="submit" wire:loading.attr="disabled" class="shop-btn shop-btn-outline w-full">
                <x-shop.icon name="plus" /> Tambah rekening
            </button>
        </form>
    </section>
</div>