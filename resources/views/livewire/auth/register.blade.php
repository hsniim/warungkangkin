<div class="max-w-sm mx-auto pt-4 space-y-4">
    <div class="flex items-center gap-2">
        <a href="{{ route('home') }}" wire:navigate class="btn btn-sm btn-circle bg-base-100 border-base-300">
            ←
        </a>
        <div>
            <h1 class="font-bold text-lg leading-tight">Daftar Akun Pembeli</h1>
            <p class="text-xs text-base-content/60">Simpan riwayat belanja & isi data otomatis saat checkout</p>
        </div>
    </div>

    <form wire:submit="register" class="bg-base-100 p-5 rounded-2xl shadow-xs border border-base-200 space-y-3">
        <div>
            <label class="block text-xs font-semibold mb-1">Nama Lengkap / Panggilan *</label>
            <input
                type="text"
                wire:model="name"
                placeholder="Contoh: Ibu Siti / Pak Budi"
                class="input input-bordered input-sm w-full rounded-xl"
            />
            @error('name') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1">Nomor WhatsApp Aktif *</label>
            <input
                type="tel"
                wire:model="phone"
                placeholder="Contoh: 081234567890"
                class="input input-bordered input-sm w-full rounded-xl"
            />
            <p class="text-[11px] text-base-content/60 mt-1">
                Pesanan lama dengan nomor WA ini otomatis tersambung ke akun Anda.
            </p>
            @error('phone') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1">Email (Opsional)</label>
            <input
                type="email"
                wire:model="email"
                placeholder="Boleh dikosongkan"
                class="input input-bordered input-sm w-full rounded-xl"
            />
            @error('email') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1">Buat Password *</label>
            <input
                type="password"
                wire:model="password"
                placeholder="Minimal 6 karakter"
                class="input input-bordered input-sm w-full rounded-xl"
            />
            @error('password') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1">Ulangi Password *</label>
            <input
                type="password"
                wire:model="password_confirmation"
                placeholder="Ketik ulang password"
                class="input input-bordered input-sm w-full rounded-xl"
            />
        </div>

        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary btn-sm w-full h-10 rounded-xl font-bold mt-1">
            Daftar Sekarang
        </button>

        <p class="text-center text-xs text-base-content/70 pt-1">
            Sudah punya akun?
            <a
                href="{{ route('customer.login', $redirect ? ['redirect' => $redirect] : []) }}"
                wire:navigate
                class="text-primary font-bold link link-hover"
            >
                Masuk di sini
            </a>
        </p>
    </form>
</div>