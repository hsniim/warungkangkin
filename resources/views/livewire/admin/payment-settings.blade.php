<div class="space-y-4">
    <div>
        <h1 class="font-bold text-lg">QRIS & Rekening Bank</h1>
        <p class="text-xs text-base-content/60">Atur dan edit tujuan pembayaran non-tunai untuk pelanggan</p>
    </div>

    {{-- 1. Pengaturan QRIS --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-sm">1. Kode QRIS Warung Kangkin</h2>
            <label class="flex items-center gap-2 text-xs cursor-pointer">
                <span class="font-medium">{{ $qrisActive ? 'Aktif' : 'Nonaktif' }}</span>
                <input type="checkbox" wire:model="qrisActive" class="toggle toggle-primary toggle-xs" />
            </label>
        </div>

        @if ($qrisAccount && $qrisAccount->qr_image_path)
            <div class="p-3 bg-base-200/60 rounded-xl text-center space-y-1.5">
                <img
                    src="/storage/{{ ltrim($qrisAccount->qr_image_path, '/') }}"
                    alt="QRIS Warung Kangkin"
                    class="w-48 mx-auto rounded-xl border border-base-300 bg-white"
                >
                <p class="text-xs text-base-content/70">a.n. <strong>{{ $qrisAccount->account_holder }}</strong></p>
            </div>
        @endif

        <form
            wire:submit="saveQris"
            x-data="{
                compressing: false,
                async handleQrisFile(event) {
                    const rawFile = event.target.files[0];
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
            class="space-y-2.5"
        >
            <div>
                <label class="label py-0.5 text-xs font-semibold">Nama Merchant / Pemilik QRIS</label>
                <input type="text" wire:model="qrisHolder" class="input input-bordered input-sm w-full rounded-xl" />
            </div>

            <div>
                <label class="label py-0.5 text-xs font-semibold">
                    {{ $qrisAccount?->qr_image_path ? 'Ganti Gambar QRIS (Opsional)' : 'Upload Gambar QRIS' }}
                </label>
                <input type="file" x-on:change="handleQrisFile($event)" accept="image/*" class="file-input file-input-bordered file-input-sm w-full rounded-xl" />
                <p x-show="compressing" style="display: none;" class="text-xs text-info mt-1">Mengoptimalkan gambar QRIS...</p>
                @error('qrisImage') <p class="text-error text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <button type="submit" wire:loading.attr="disabled" x-bind:disabled="compressing" class="btn btn-primary btn-sm w-full rounded-xl font-bold">
                Simpan Pengaturan QRIS
            </button>
        </form>
    </div>

    {{-- 2. Pengaturan & Edit Rekening Transfer Bank --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
        <h2 class="font-bold text-sm">2. Rekening Transfer Bank</h2>

        <div class="space-y-2.5">
            @foreach ($bankAccounts as $bank)
                <div wire:key="bank-{{ $bank->id }}" class="p-3 rounded-xl bg-base-200/60 border border-base-300 space-y-2">
                    @if ($editingBankId === $bank->id)
                        {{-- Form Edit Rekening Inline --}}
                        <form wire:submit="updateBankAccount" class="space-y-2">
                            <p class="text-xs font-bold text-primary">Edit Rekening</p>
                            <div class="grid grid-cols-2 gap-2">
                                <input type="text" wire:model="editBankName" placeholder="Nama Bank" class="input input-bordered input-xs bg-base-100 rounded-lg h-8" />
                                <input type="text" wire:model="editAccountNumber" placeholder="No. Rekening" class="input input-bordered input-xs bg-base-100 rounded-lg h-8" />
                            </div>
                            <input type="text" wire:model="editAccountHolder" placeholder="Atas Nama" class="input input-bordered input-xs w-full bg-base-100 rounded-lg h-8" />
                            <div class="flex gap-2 justify-end">
                                <button type="button" wire:click="cancelEditBank" class="btn btn-xs btn-ghost">Batal</button>
                                <button type="submit" class="btn btn-xs btn-primary rounded-lg font-bold">Simpan Perubahan</button>
                            </div>
                        </form>
                    @else
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-sm">{{ $bank->provider_name }}</span>
                                    <span class="badge badge-xs {{ $bank->is_active ? 'badge-success' : 'badge-ghost' }}">
                                        {{ $bank->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </div>
                                <p class="font-mono text-sm font-semibold mt-0.5">{{ $bank->account_number }}</p>
                                <p class="text-xs text-base-content/60">a.n. {{ $bank->account_holder }}</p>
                            </div>

                            <div class="flex flex-wrap items-center gap-1 justify-end">
                                <button
                                    type="button"
                                    wire:click="startEditBank({{ $bank->id }})"
                                    class="btn btn-xs bg-base-100 border-base-300 rounded-lg"
                                >
                                    ✏️ Edit
                                </button>
                                <button
                                    type="button"
                                    wire:click="toggleAccount({{ $bank->id }})"
                                    class="btn btn-xs {{ $bank->is_active ? 'btn-ghost text-warning' : 'btn-outline btn-success' }}"
                                >
                                    {{ $bank->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                </button>
                                <button
                                    type="button"
                                    wire:click="deleteBankAccount({{ $bank->id }})"
                                    wire:confirm="Hapus rekening {{ $bank->provider_name }} ({{ $bank->account_number }})?"
                                    class="btn btn-xs btn-ghost text-error"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        <form wire:submit="addBankAccount" class="pt-3 border-t border-base-200 space-y-2.5">
            <p class="text-xs font-bold text-base-content/80">+ Tambah Rekening Baru</p>

            <div class="grid grid-cols-2 gap-2">
                <input type="text" wire:model="bankName" placeholder="Bank (BCA / BRI)" class="input input-bordered input-sm rounded-xl" />
                <input type="text" wire:model="accountNumber" placeholder="Nomor Rekening" class="input input-bordered input-sm rounded-xl" />
            </div>
            @error('bankName') <p class="text-error text-xs">{{ $message }}</p> @enderror
            @error('accountNumber') <p class="text-error text-xs">{{ $message }}</p> @enderror

            <input type="text" wire:model="accountHolder" placeholder="Nama Pemilik Rekening" class="input input-bordered input-sm w-full rounded-xl" />

            <button type="submit" class="btn btn-outline btn-primary btn-sm w-full rounded-xl font-bold">
                Tambah Rekening
            </button>
        </form>
    </div>
</div>