@php
    $storeSetting = \App\Models\StoreSetting::current();
    $initialCartCount = (int) (app(\App\Services\CartService::class)->getCart()['total_items'] ?? 0);

    $page = request()->route()?->getName();
    // Navigasi bawah hanya di halaman utama; halaman transaksi punya bar aksinya sendiri
    $showNav = in_array($page, ['home', 'orders.index', 'customer.account'], true);
    $isAdmin = auth()->check() && auth()->user()->isAdmin();

    $navItems = [
        ['label' => 'Beranda', 'icon' => 'home', 'href' => route('home'), 'active' => $page === 'home'],
        ['label' => 'Pesanan', 'icon' => 'receipt', 'href' => route('orders.index'), 'active' => $page === 'orders.index'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <title>{{ $title ?? $storeSetting->store_name . ' — Sembako & Kebutuhan Harian' }}</title>
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    data-theme="kangkin"
    data-page="{{ $page }}"
    data-cart-count="{{ $initialCartCount }}"
    class="min-h-dvh bg-base-200 text-base-content antialiased"
>

    {{-- Peringatan Otomatis Saat Sinyal / Internet Putus --}}
    <div wire:offline class="fixed inset-x-0 top-0 z-[70] bg-error px-4 py-2 text-center text-xs font-bold text-error-content">
        Koneksi internet terputus. Tunggu sinyal kembali sebelum melanjutkan transaksi.
    </div>

    {{-- Konten Utama --}}
    <main class="{{ $page === 'login' ? 'mx-auto max-w-xl px-4 py-4' : '' }} {{ $showNav ? 'pb-24 md:pb-10' : '' }}">
        {{ $slot }}
    </main>

    {{-- Keranjang Belanja --}}
    <livewire:cart-drawer />

    {{-- Navigasi Bawah Pelanggan --}}
    @if ($showNav)
        <nav
            class="fixed inset-x-0 bottom-0 z-30 border-t border-base-300 bg-base-100 md:hidden"
            style="padding-bottom: env(safe-area-inset-bottom)"
            aria-label="Navigasi utama"
        >
            <div class="mx-auto grid h-16 max-w-xl grid-cols-4 text-[11px] font-semibold">
                <a href="{{ route('home') }}" wire:navigate class="flex flex-col items-center justify-center gap-1 {{ $page === 'home' ? 'text-primary' : 'text-base-content/55' }}">
                    <x-shop.icon name="home" class="size-6" :filled="$page === 'home'" />
                    Beranda
                </a>

                <button
                    type="button"
                    x-data="{ n: {{ $initialCartCount }} }"
                    x-on:cart-updated.window="n = $event.detail.totalItems ?? 0"
                    x-on:click="$dispatch('open-cart')"
                    data-open-cart
                    class="flex cursor-pointer flex-col items-center justify-center gap-1 text-base-content/55"
                >
                    <span class="relative">
                        <x-shop.icon name="cart" class="size-6" />
                        <span x-cloak x-show="n > 0" x-text="n > 99 ? '99+' : n" class="absolute -right-2.5 -top-1.5 grid h-[18px] min-w-[18px] place-items-center rounded-full border-2 border-base-100 bg-error px-1 text-[10px] font-extrabold text-error-content"></span>
                    </span>
                    Keranjang
                </button>

                <a href="{{ route('orders.index') }}" wire:navigate class="flex flex-col items-center justify-center gap-1 {{ $page === 'orders.index' ? 'text-primary' : 'text-base-content/55' }}">
                    <x-shop.icon name="receipt" class="size-6" :filled="$page === 'orders.index'" />
                    Pesanan
                </a>

                <a
                    href="{{ $isAdmin ? route('admin.orders') : (auth()->check() ? route('customer.account') : route('customer.login')) }}"
                    @if (! $isAdmin) wire:navigate @endif
                    class="flex flex-col items-center justify-center gap-1 {{ $page === 'customer.account' ? 'text-primary' : 'text-base-content/55' }}"
                >
                    <x-shop.icon name="user" class="size-6" :filled="$page === 'customer.account'" />
                    {{ $isAdmin ? 'Admin' : (auth()->check() ? 'Akun' : 'Masuk') }}
                </a>
            </div>
        </nav>
    @endif

    {{-- Toast Notifikasi (tetap tampil saat pindah halaman) --}}
    @persist('toast')
        <div
            x-data="{
                show: false,
                message: '',
                type: 'success',
                timer: null,
                notify(detail) {
                    this.message = detail.message || '';
                    this.type = detail.type || 'success';
                    this.show = true;
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => { this.show = false }, this.type === 'error' ? 4500 : 2600);
                }
            }"
            x-on:toast.window="notify($event.detail)"
            x-cloak
            x-show="show"
            x-transition.opacity.duration.200ms
            class="pointer-events-none fixed inset-x-0 top-16 z-[60] flex justify-center px-4"
            role="status"
            aria-live="polite"
        >
            <div
                x-on:click="show = false"
                class="pointer-events-auto flex max-w-md items-center gap-2.5 rounded-2xl bg-[#1c1c1c] px-4 py-3 text-[13px] font-semibold text-white shadow-lg"
            >
                <span class="size-2 shrink-0 rounded-full" :class="type === 'error' ? 'bg-[#ff5a66]' : 'bg-[#3ddc52]'"></span>
                <span x-text="message"></span>
            </div>
        </div>
    @endpersist

</body>
</html>