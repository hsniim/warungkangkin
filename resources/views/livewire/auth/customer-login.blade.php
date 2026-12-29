<div class="min-h-dvh bg-base-100 md:bg-base-200 md:pb-16">
    <x-shop.appbar title="Masuk" :back="$redirect === 'checkout' ? route('checkout') : route('home')" class="!border-0 md:hidden" />

    <div class="mx-auto max-w-sm px-5 pb-10 pt-2 md:mt-12 md:max-w-md md:rounded-3xl md:border md:border-base-300 md:bg-base-100 md:px-10 md:py-10">
        <h2 class="text-2xl font-extrabold leading-tight">Selamat datang kembali</h2>
        <p class="mt-1 text-sm text-base-content/60">Pesan lebih cepat dan simpan riwayat belanja.</p>

        <form wire:submit="authenticate" class="mt-6 space-y-4" novalidate x-data="{ show: false }">
            <div>
                <label for="login_id" class="shop-label">Nomor WhatsApp atau email</label>
                <input id="login_id" type="text" autocomplete="username" autocapitalize="none" wire:model="login_id" placeholder="081234567890" class="shop-input">
                @error('login_id') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="shop-label">Password</label>
                <div class="relative">
                    <input id="password" type="password" :type="show ? 'text' : 'password'" autocomplete="current-password" wire:model="password" class="shop-input pr-12">
                    <button type="button" x-on:click="show = ! show" class="absolute right-1 top-0.5 grid size-11 cursor-pointer place-items-center" :class="show ? 'text-primary' : 'text-base-content/40'" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
                        <x-shop.icon name="eye" />
                    </button>
                </div>
                @error('password') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>

            <label class="flex cursor-pointer items-center gap-2.5 text-[13px]">
                <input type="checkbox" wire:model="remember" class="checkbox checkbox-primary checkbox-sm">
                Ingat saya di perangkat ini
            </label>

            <button type="submit" wire:loading.attr="disabled" class="shop-btn shop-btn-primary w-full">
                <span wire:loading wire:target="authenticate" class="loading loading-spinner loading-xs"></span>
                Masuk
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-base-content/65">
            Belum punya akun?
            <a href="{{ route('customer.register', $redirect ? ['redirect' => $redirect] : []) }}" wire:navigate class="font-bold text-primary">Daftar gratis</a>
        </p>
        <p class="mt-2 text-center">
            <a href="{{ $redirect === 'checkout' ? route('checkout') : route('home') }}" wire:navigate class="inline-block py-2 text-[13px] font-semibold text-base-content/55">Lanjut tanpa akun</a>
        </p>
    </div>
</div>