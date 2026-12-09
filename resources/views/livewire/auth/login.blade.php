<div class="max-w-sm mx-auto pt-6 space-y-4">
    <div class="bg-base-100 p-6 rounded-2xl shadow-xs border border-base-200 space-y-4">
        <div class="text-center space-y-1">
            <span class="text-3xl">🔐</span>
            <h1 class="font-bold text-lg">Login Pemilik Warung</h1>
            <p class="text-xs text-base-content/60">Masuk untuk mengelola pesanan & stok Warung Kangkin</p>
        </div>

        <form wire:submit="authenticate" class="space-y-3">
            <div>
                <label class="label py-1 text-xs font-semibold">Nomor WhatsApp atau Email</label>
                <input
                    type="text"
                    wire:model="login_id"
                    placeholder="081234567890"
                    class="input input-bordered w-full rounded-xl bg-base-100"
                    autofocus
                />
                @error('login_id') <p class="text-error text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label py-1 text-xs font-semibold">Password</label>
                <input
                    type="password"
                    wire:model="password"
                    placeholder="••••••••"
                    class="input input-bordered w-full rounded-xl bg-base-100"
                />
                @error('password') <p class="text-error text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <label class="flex items-center gap-2 cursor-pointer pt-1">
                <input type="checkbox" wire:model="remember" class="checkbox checkbox-primary checkbox-xs" />
                <span class="text-xs text-base-content/70">Ingat sesi login di perangkat ini</span>
            </label>

            <button
                type="submit"
                wire:loading.attr="disabled"
                class="btn btn-primary w-full rounded-xl font-bold"
            >
                <span wire:loading.remove>Masuk ke Panel Admin</span>
                <span wire:loading>Memeriksa...</span>
            </button>
        </form>
    </div>
</div>