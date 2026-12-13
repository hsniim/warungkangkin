<div class="space-y-4 pb-6">
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-bold text-lg">Manajemen Akun Pelanggan</h1>
            <p class="text-xs text-base-content/60">Kelola data pelanggan terdaftar, reset password, atau buat akun baru</p>
        </div>

        <button type="button" wire:click="openCreateModal" class="btn btn-primary btn-sm rounded-xl font-bold">
            + Tambah Pelanggan
        </button>
    </div>

    <input
        type="search"
        wire:model.live.debounce.300ms="search"
        placeholder="Cari nama pelanggan, nomor WA, atau email..."
        class="input input-bordered input-sm w-full bg-base-100 rounded-xl"
    />

    <div class="space-y-2.5">
        @forelse ($customers as $cust)
            @php
                $displayEmail = str_ends_with((string) $cust->email, '@warungkangkin.local') ? null : $cust->email;
            @endphp
            <div wire:key="cust-{{ $cust->id }}" class="bg-base-100 p-4 rounded-2xl border border-base-200 shadow-2xs flex flex-wrap items-center justify-between gap-3">
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <p class="font-bold text-sm">{{ $cust->name }}</p>
                        <span class="badge badge-xs badge-ghost font-mono">{{ $cust->phone ?? 'Tanpa WA' }}</span>
                    </div>
                    @if ($displayEmail)
                        <p class="text-xs text-base-content/60">{{ $displayEmail }}</p>
                    @endif
                    <p class="text-[11px] text-base-content/70">
                        Belanja Selesai: <strong>{{ $cust->completed_orders_count }}x</strong> · Total: <strong class="text-primary">Rp {{ number_format((float) ($cust->completed_total_spent ?? 0), 0, ',', '.') }}</strong>
                    </p>
                </div>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        wire:click="openEditModal({{ $cust->id }})"
                        class="btn btn-xs btn-outline btn-primary rounded-lg font-semibold"
                    >
                        ✏️ Edit / Reset Sandi
                    </button>
                    <button
                        type="button"
                        wire:click="confirmDeleteCustomer({{ $cust->id }})"
                        class="btn btn-xs btn-ghost text-error rounded-lg"
                    >
                        Hapus
                    </button>
                </div>
            </div>
        @empty
            <div class="bg-base-100 rounded-2xl p-10 text-center shadow-xs space-y-2">
                <p class="text-3xl">👥</p>
                <p class="font-bold text-sm">Belum ada akun pelanggan terdaftar</p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $customers->links() }}
    </div>

    {{-- Modal Create / Edit Pelanggan --}}
    @if ($showFormModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="bg-base-100 w-full max-w-md rounded-2xl shadow-2xl p-5 space-y-3.5">
                <div class="flex items-center justify-between">
                    <h2 class="font-bold text-base">{{ $editingCustomerId ? 'Edit Akun Pelanggan' : 'Buat Akun Pelanggan Baru' }}</h2>
                    <button type="button" wire:click="$set('showFormModal', false)" class="btn btn-xs btn-circle btn-ghost">✕</button>
                </div>

                <form wire:submit="saveCustomer" class="space-y-3">
                    <div>
                        <label class="label py-0.5 text-xs font-semibold">Nama Lengkap *</label>
                        <input type="text" wire:model="name" class="input input-bordered input-sm w-full rounded-xl" />
                        @error('name') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label py-0.5 text-xs font-semibold">Nomor WhatsApp *</label>
                        <input type="tel" wire:model="phone" placeholder="081234567890" class="input input-bordered input-sm w-full rounded-xl" />
                        @error('phone') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label py-0.5 text-xs font-semibold">Email (Opsional)</label>
                        <input type="email" wire:model="email" placeholder="nama@email.com" class="input input-bordered input-sm w-full rounded-xl" />
                        @error('email') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="label py-0.5 text-xs font-semibold">
                            {{ $editingCustomerId ? 'Password Baru (Kosongkan jika tidak diubah)' : 'Password Akun *' }}
                        </label>
                        <input type="text" wire:model="password" placeholder="Minimal 6 karakter" class="input input-bordered input-sm w-full rounded-xl" />
                        @error('password') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showFormModal', false)" class="btn btn-ghost btn-sm rounded-xl">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm rounded-xl font-bold">Simpan Akun</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Hapus Akun Pelanggan --}}
    @if ($deletingCustomerId)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/65 p-4">
            <div class="bg-base-100 w-full max-w-sm rounded-2xl shadow-2xl p-5 space-y-3.5 text-center">
                <p class="text-3xl">⚠️</p>
                <h3 class="font-extrabold text-base">Hapus Akun Pelanggan?</h3>
                <p class="text-xs text-base-content/75">
                    Akun <strong>{{ $deletingCustomerName }}</strong> akan dihapus. Riwayat transaksi & laporan keuangan sebelumnya tetap tersimpan utuh.
                </p>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button type="button" wire:click="$set('deletingCustomerId', null)" class="btn btn-ghost btn-sm rounded-xl">Batal</button>
                    <button type="button" wire:click="deleteCustomer" class="btn btn-error btn-sm text-error-content rounded-xl font-bold">
                        Ya, Hapus Akun
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>