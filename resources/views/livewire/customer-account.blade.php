<div class="space-y-4 pb-6">
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <a href="{{ route('home') }}" wire:navigate class="btn btn-sm btn-circle bg-base-100 border-base-300">
                ←
            </a>
            <div>
                <h1 class="font-bold text-lg leading-tight">Akun Saya</h1>
                <p class="text-xs text-base-content/60">Edit data diri, nomor WA, email, & password</p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-xs btn-outline btn-error rounded-xl font-semibold">
                Keluar
            </button>
        </form>
    </div>

    {{-- Ringkasan Status Pelanggan --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 flex items-center justify-between gap-3">
        <div>
            <p class="font-extrabold text-base">{{ $user->name }}</p>
            <p class="text-xs text-base-content/70 font-mono mt-0.5">{{ $user->phone }}</p>
            <span class="badge badge-xs badge-success mt-1.5 font-semibold">
                {{ $completedOrdersCount }}x Pesanan Selesai
            </span>
        </div>

        <a href="{{ route('orders.index') }}" wire:navigate class="btn btn-sm btn-primary rounded-xl font-bold shrink-0">
            🧾 Riwayat Nota
        </a>
    </div>

    {{-- Edit Profil Lengkap --}}
    <form wire:submit="updateProfile" class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
        <h2 class="font-bold text-sm">1. Data Diri & Kontak</h2>

        <div>
            <label class="block text-xs font-semibold mb-1">Nama Lengkap *</label>
            <input type="text" wire:model="name" class="input input-bordered input-sm w-full rounded-xl" />
            @error('name') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1">Nomor WhatsApp Aktif *</label>
            <input type="tel" wire:model="phone" class="input input-bordered input-sm w-full rounded-xl" />
            @error('phone') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1">Email (Opsional)</label>
            <input type="email" wire:model="email" placeholder="Boleh dikosongkan" class="input input-bordered input-sm w-full rounded-xl" />
            @error('email') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary btn-sm w-full rounded-xl font-bold">
            Simpan Perubahan Profil
        </button>
    </form>

    {{-- Ganti Password --}}
    <form wire:submit="updatePassword" class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
        <h2 class="font-bold text-sm">2. Ubah Password</h2>

        <div>
            <label class="block text-xs font-semibold mb-1">Password Lama *</label>
            <input type="password" wire:model="current_password" class="input input-bordered input-sm w-full rounded-xl" />
            @error('current_password') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div>
                <label class="block text-xs font-semibold mb-1">Password Baru *</label>
                <input type="password" wire:model="new_password" placeholder="Min. 6 karakter" class="input input-bordered input-sm w-full rounded-xl" />
                @error('new_password') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-semibold mb-1">Ulangi Password Baru *</label>
                <input type="password" wire:model="new_password_confirmation" class="input input-bordered input-sm w-full rounded-xl" />
            </div>
        </div>

        <button type="submit" wire:loading.attr="disabled" class="btn btn-outline btn-neutral btn-sm w-full rounded-xl font-bold">
            Perbarui Password
        </button>
    </form>
</div>