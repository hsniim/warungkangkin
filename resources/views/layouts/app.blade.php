@php
    $storeSetting = \App\Models\StoreSetting::current();
    $initialCartCount = app(\App\Services\CartService::class)->getCart()['total_items'] ?? 0;
@endphp
<!DOCTYPE html>
<html lang="id" data-theme="emerald">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>{{ $title ?? $storeSetting->store_name . ' — Sembako & Kebutuhan Harian' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-base-200 text-base-content min-h-screen antialiased pb-24">

    {{-- Peringatan Otomatis Saat Sinyal / Internet Putus --}}
    <div wire:offline class="bg-error text-error-content text-xs font-bold text-center py-2 px-4 sticky top-0 z-50 shadow-md">
        📡 Koneksi internet terputus. Menunggu sinyal kembali sebelum melanjutkan transaksi...
    </div>

    {{-- Header Pelanggan --}}
    <header class="sticky top-0 z-30 bg-base-100/95 backdrop-blur border-b border-base-200">
        <div class="max-w-xl mx-auto px-4 h-14 flex items-center justify-between gap-2">
            {{-- Sisi Kiri: Nama & Status Warung --}}
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-2 min-w-0">
                <span class="text-xl shrink-0">🏪</span>
                <div class="min-w-0">
                    <p class="font-extrabold text-sm sm:text-base text-primary leading-tight truncate">
                        {{ $storeSetting->store_name }}
                    </p>
                    <p class="text-[11px] text-base-content/60 flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full {{ $storeSetting->is_open ? 'bg-success' : 'bg-error' }}"></span>
                        <span>{{ $storeSetting->is_open ? 'Buka' : 'Tutup' }} · {{ $storeSetting->open_time }}–{{ $storeSetting->close_time }} WIB</span>
                    </p>
                </div>
            </a>

            {{-- Sisi Kanan: Tombol Masuk / Profil Akun --}}
            <div class="flex items-center gap-2 shrink-0">
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.orders') }}" wire:navigate class="btn btn-xs btn-neutral rounded-xl font-bold">
                            ⚙️ Panel Admin
                        </a>
                    @else
                        <a href="{{ route('customer.account') }}" wire:navigate class="btn btn-xs bg-base-200 border-base-300 rounded-xl font-semibold">
                            👤 {{ \Illuminate\Support\Str::limit(auth()->user()->name, 14) }}
                        </a>
                    @endif
                @else
                    <a href="{{ route('customer.login') }}" wire:navigate class="btn btn-xs btn-outline btn-primary rounded-xl font-bold">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </header>

    {{-- Konten Utama --}}
    <main class="max-w-xl mx-auto px-4 pt-4">
        {{ $slot }}
    </main>

    {{-- Drawer / Modal Keranjang Belanja --}}
    @if (class_exists(\App\Livewire\CartDrawer::class))
        <livewire:cart-drawer />
    @elseif (class_exists(\App\Livewire\CartModal::class))
        <livewire:cart-modal />
    @elseif (class_exists(\App\Livewire\FloatingCart::class))
        <livewire:floating-cart />
    @endif

    {{-- Navigasi Bawah Pelanggan --}}
    @unless (request()->routeIs('checkout'))
        <nav
            x-data="{ cartCount: {{ (int) $initialCartCount }} }"
            x-on:cart-updated.window="cartCount = $event.detail.totalItems ?? 0"
            class="fixed bottom-0 inset-x-0 z-30 bg-base-100 border-t border-base-200 shadow-lg"
        >
            <div class="max-w-xl mx-auto px-2 h-16 grid grid-cols-4 items-center text-xs">
                <a
                    href="{{ route('home') }}"
                    wire:navigate
                    class="flex flex-col items-center justify-center gap-0.5 py-1 {{ request()->routeIs('home') || request()->routeIs('products.show') ? 'text-primary font-bold' : 'text-base-content/60' }}"
                >
                    <span class="text-lg leading-none">🏠</span>
                    <span>Belanja</span>
                </a>

                <button
                    type="button"
                    x-on:click="$dispatch('open-cart')"
                    class="relative flex flex-col items-center justify-center gap-0.5 py-1 text-base-content/70 hover:text-primary cursor-pointer"
                >
                    <span class="text-lg leading-none">🛒</span>
                    <span>Keranjang</span>
                    <span
                        x-show="cartCount > 0"
                        x-text="cartCount"
                        style="{{ $initialCartCount > 0 ? '' : 'display: none;' }}"
                        class="badge badge-primary badge-xs font-bold absolute top-1 right-5"
                    >{{ $initialCartCount }}</span>
                </button>

                <a
                    href="{{ route('orders.index') }}"
                    wire:navigate
                    class="flex flex-col items-center justify-center gap-0.5 py-1 {{ request()->routeIs('orders.*') ? 'text-primary font-bold' : 'text-base-content/60' }}"
                >
                    <span class="text-lg leading-none">🧾</span>
                    <span>Pesanan</span>
                </a>

                @auth
                    <a
                        href="{{ auth()->user()->isAdmin() ? route('admin.orders') : route('customer.account') }}"
                        wire:navigate
                        class="flex flex-col items-center justify-center gap-0.5 py-1 {{ request()->routeIs('customer.account') ? 'text-primary font-bold' : 'text-base-content/60' }}"
                    >
                        <span class="text-lg leading-none">👤</span>
                        <span>{{ auth()->user()->isAdmin() ? 'Admin' : 'Akun' }}</span>
                    </a>
                @else
                    <a
                        href="{{ route('customer.login') }}"
                        wire:navigate
                        class="flex flex-col items-center justify-center gap-0.5 py-1 {{ request()->routeIs('customer.*') ? 'text-primary font-bold' : 'text-base-content/60' }}"
                    >
                        <span class="text-lg leading-none">🔑</span>
                        <span>Masuk</span>
                    </a>
                @endauth
            </div>
        </nav>
    @endunless

    {{-- Toast Notifikasi --}}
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
                this.timer = setTimeout(() => { this.show = false }, 2800);
            }
        }"
        x-on:toast.window="notify($event.detail)"
        x-show="show"
        x-transition.opacity.duration.200ms
        style="display: none;"
        class="fixed top-16 inset-x-0 z-50 flex justify-center px-4 pointer-events-none"
    >
        <div
            class="alert shadow-lg max-w-md py-2.5 px-4 text-sm font-medium pointer-events-auto"
            :class="type === 'error' ? 'alert-error text-error-content' : 'alert-neutral'"
        >
            <span x-text="message"></span>
        </div>
    </div>

</body>
</html>