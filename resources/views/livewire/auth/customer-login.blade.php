<div class="max-w-sm mx-auto pt-4 space-y-4">
    <div class="flex items-center gap-2">
        <a href="{{ route('home') }}" wire:navigate class="btn btn-sm btn-circle bg-base-100 border-base-300">
            ←
        </a>
        <div>
            <h1 class="font-bold text-lg leading-tight">Masuk Akun</h1>
            <p class="text-xs text-base-content/60">Lihat riwayat belanja dan pesan lebih cepat</p>
        </div>
    </div>

    <form wire:submit="authenticate" class="bg-base-100 p-5 rounded-2xl shadow-xs border border-base-200 space-y-3">
        <div>
            <label class="block text-xs font-semibold mb-1">Nomor WhatsApp atau Email *</label>
            <input
                type="text"
                wire:model="login_id"
                placeholder="Contoh: 081234567890"
                class="input input-bordered input-sm w-full rounded-xl"
            />
            @error('login_id') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="block text-xs font-semibold mb-1">Password *</label>
            <input
                type="password"
                wire:model="password"
                placeholder="Masukkan password Anda"
                class="input input-bordered input-sm w-full rounded-xl"
            />
            @error('password') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-xs cursor-pointer">
            <input type="checkbox" wire:model="remember" class="checkbox checkbox-primary checkbox-xs" />
            <span>Ingat saya di perangkat ini</span>
        </label>

        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary btn-sm w-full h-10 rounded-xl font-bold">
            Masuk
        </button>

        <div class="pt-2 border-t border-base-200 text-center space-y-2">
            <p class="text-xs text-base-content/70">
                Belum punya akun?
                <a
                    href="{{ route('customer.register', $redirect ? ['redirect' => $redirect] : []) }}"
                    wire:navigate
                    class="text-primary font-bold link link-hover"
                >
                    Daftar Gratis
                </a>
            </p>

            <a
                href="{{ $redirect === 'checkout' ? route('checkout') : route('home') }}"
                wire:navigate
                class="block text-[11px] text-base-content/50 link link-hover"
            >
                Lanjut belanja tanpa akun →
            </a>
        </div>
    </form>
</div>