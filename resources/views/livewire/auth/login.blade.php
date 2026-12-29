<div class="min-h-dvh bg-base-100 md:bg-base-200 md:pb-16">
    <x-shop.appbar title="Masuk admin" :back="route('home')" class="!border-0 md:hidden" />

    <div class="mx-auto max-w-sm px-5 pb-10 pt-4 md:mt-12 md:max-w-md md:rounded-3xl md:border md:border-base-300 md:bg-base-100 md:px-10 md:py-10">
        <span class="grid size-14 place-items-center rounded-2xl bg-accent text-white">
            <x-shop.icon name="store" class="size-8" />
        </span>
        <h2 class="mt-4 text-2xl font-extrabold leading-tight">Panel pemilik warung</h2>
        <p class="mt-1 text-sm text-base-content/60">Kelola pesanan, stok, dan laporan.</p>

        <form wire:submit="authenticate" class="mt-6 space-y-4" novalidate x-data="{ show: false }">
            <div>
                <label for="login_id" class="shop-label">Nomor WhatsApp atau email</label>
                <input id="login_id" type="text" autocomplete="username" autocapitalize="none" wire:model="login_id" placeholder="081234567890" class="shop-input" autofocus>
                @error('login_id') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="password" class="shop-label">Password</label>
                <div class="relative">
                    <input id="password" type="password" :type="show ? 'text' : 'password'" autocomplete="current-password" wire:model="password" class="shop-input pr-12">
                    <button type="button" x-on:click="show = ! show" class="shop-iconbtn absolute right-0.5 top-0.5" :class="show ? 'text-primary' : 'text-base-content/40'" :aria-label="show ? 'Sembunyikan password' : 'Tampilkan password'">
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
    </div>
</div>