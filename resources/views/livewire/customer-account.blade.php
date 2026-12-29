<div>
    <x-shop.appbar :title="$user ? 'Akun saya' : 'Akun'" :back="route('home')" max-class="lg:max-w-4xl">
        <x-shop.top-actions />
    </x-shop.appbar>

    <div class="mx-auto max-w-xl space-y-2 sm:space-y-3 sm:pt-3 lg:max-w-4xl lg:columns-2 lg:gap-x-4 lg:space-y-0 lg:[&>*]:mb-3 lg:[&>*]:break-inside-avoid">
        @unless ($user)
            {{-- Tamu: tetap bisa memantau pesanan di perangkat ini, dan diajak masuk atau daftar --}}
            <section class="shop-block">
                <div class="flex items-start gap-3">
                    <span class="grid size-12 shrink-0 place-items-center rounded-full bg-base-200 text-base-content/60">
                        <x-shop.icon name="user" class="size-6" />
                    </span>
                    <div class="min-w-0">
                        <p class="text-base font-extrabold">Belanja tanpa akun juga bisa</p>
                        <p class="mt-0.5 text-[13px] leading-relaxed text-base-content/65">Daftar supaya riwayat dan status pesanan tidak hilang saat ganti HP atau menghapus data browser.</p>
                    </div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <a href="{{ route('customer.login') }}" wire:navigate class="shop-btn shop-btn-outline">Masuk</a>
                    <a href="{{ route('customer.register') }}" wire:navigate class="shop-btn shop-btn-primary">Daftar</a>
                </div>
            </section>

            <x-shop.active-orders :orders="$activeOrders" :summary="$orderSummary" />

            <a href="{{ route('orders.index') }}" wire:navigate class="shop-block flex items-center gap-3">
                <x-shop.icon name="receipt" class="size-6 text-primary" />
                <span class="flex-1">
                    <span class="block text-sm font-bold">Cek pesanan dengan nomor WhatsApp</span>
                    <span class="block text-xs text-base-content/55">Cari nota pesanan Anda sebelumnya</span>
                </span>
                <x-shop.icon name="chevron" class="size-4 text-base-content/40" />
            </a>

            <x-shop.install-app class="px-4 pt-3" />
        @else
        <a href="{{ route('customer.profile') }}" wire:navigate class="shop-block flex items-center gap-3 active:bg-base-200">
            <span class="grid size-14 shrink-0 place-items-center rounded-full bg-accent text-xl font-extrabold text-white">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <span class="min-w-0 flex-1">
                <span class="block truncate text-base font-extrabold">{{ $user->name }}</span>
                <span class="block text-[13px] text-base-content/60">{{ $user->phone }}</span>
                <span class="mt-0.5 block text-xs font-semibold text-primary">Lihat dan ubah profil</span>
            </span>
            <x-shop.icon name="chevron" class="size-4 shrink-0 text-base-content/40" />
        </a>

        <section class="shop-block">
            <a href="{{ route('orders.index') }}" wire:navigate class="flex items-center gap-3">
                <x-shop.icon name="receipt" class="size-6 text-primary" />
                <span class="flex-1">
                    <span class="block text-sm font-bold">Riwayat pesanan</span>
                    <span class="block text-xs text-base-content/55">{{ $completedOrdersCount }} pesanan selesai</span>
                </span>
                <x-shop.icon name="chevron" class="size-4 text-base-content/40" />
            </a>
        </section>

        <x-shop.active-orders :orders="$activeOrders" :summary="$orderSummary" />

        <x-shop.install-app class="px-4 pt-3" />

        <form method="POST" action="{{ route('logout') }}" class="px-4 py-4">
            @csrf
            <button type="submit" class="shop-btn w-full border border-base-300 bg-base-100 text-error">Keluar dari akun</button>
        </form>
        @endunless
    </div>
</div>