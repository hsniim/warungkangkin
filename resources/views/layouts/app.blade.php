<!DOCTYPE html>
<html lang="id" data-theme="emerald">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>{{ $title ?? 'Warung Kangkin — Belanja Sembako & Kebutuhan Harian' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-base-200 text-base-content min-h-screen antialiased pb-24">

    @php
        $initialCartCount = array_sum(session('warungkangkin_cart', []));
    @endphp

    {{-- 1. Header Atas --}}
    <header class="sticky top-0 z-30 bg-primary text-primary-content shadow-sm">
        <div class="max-w-2xl mx-auto px-4 h-14 flex items-center justify-between">
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-2 font-bold text-lg tracking-tight">
                <span class="text-2xl">🏪</span>
                <span>Warung Kangkin</span>
            </a>
            <span class="badge badge-sm bg-primary-content/20 text-primary-content border-0 font-medium">
                Ambil di Warung
            </span>
        </div>
    </header>

    {{-- 2. Area Konten Halaman --}}
    <main class="max-w-2xl mx-auto px-4 pt-4">
        {{ $slot }}
    </main>

    {{-- 3. Notifikasi Toast (Digerakkan oleh Alpine.js saat menerima event 'toast') --}}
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
                this.timer = setTimeout(() => { this.show = false }, 2500);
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

    {{-- 4. Komponen Laci Keranjang (Akan dibuat di Langkah 5) --}}
    <livewire:cart-drawer />

    {{-- 5. Navigasi Bawah (Thumb-Friendly) --}}
    <nav class="fixed bottom-0 inset-x-0 z-30 bg-base-100 border-t border-base-300 shadow-[0_-2px_10px_rgba(0,0,0,0.04)]">
        <div class="max-w-2xl mx-auto grid grid-cols-3 h-16">
            {{-- Menu Katalog --}}
            <a
                href="{{ route('home') }}"
                wire:navigate
                class="flex flex-col items-center justify-center gap-0.5 text-xs font-medium {{ request()->routeIs('home') ? 'text-primary font-semibold' : 'text-base-content/70' }}"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                </svg>
                <span>Katalog</span>
            </a>

            {{-- Menu Keranjang (Memicu event 'open-cart' & mendengarkan update jumlah item) --}}
            <button
                type="button"
                x-data="{ count: {{ $initialCartCount }} }"
                x-on:cart-updated.window="count = $event.detail.totalItems"
                x-on:click="$dispatch('open-cart')"
                class="relative flex flex-col items-center justify-center gap-0.5 text-xs font-medium text-base-content/70 hover:text-primary cursor-pointer"
            >
                <div class="relative">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <span
                        x-show="count > 0"
                        x-text="count"
                        style="{{ $initialCartCount > 0 ? '' : 'display: none;' }}"
                        class="badge badge-primary badge-xs absolute -top-1.5 -right-2.5 font-bold"
                    >
                        {{ $initialCartCount }}
                    </span>
                </div>
                <span>Keranjang</span>
            </button>

            {{-- Menu Lacak Pesanan --}}
            <button
                type="button"
                x-on:click="$dispatch('toast', { message: 'Halaman lacak pesanan akan dibangun setelah checkout selesai.', type: 'success' })"
                class="flex flex-col items-center justify-center gap-0.5 text-xs font-medium text-base-content/70 hover:text-primary cursor-pointer"
            >
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <span>Pesanan</span>
            </button>
        </div>
    </nav>

</body>
</html>