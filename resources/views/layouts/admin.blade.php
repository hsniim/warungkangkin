<!DOCTYPE html>
<html lang="id" data-theme="emerald">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>{{ $title ?? 'Panel Admin — Warung Kangkin' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-base-200 text-base-content min-h-screen antialiased pb-12">

    {{-- Peringatan Otomatis Saat Sinyal / Internet Putus --}}
    <div wire:offline class="bg-error text-error-content text-xs font-bold text-center py-2 px-4 sticky top-0 z-50 shadow-md">
        📡 Koneksi internet admin terputus. Pembaruan otomatis dijeda hingga sinyal kembali...
    </div>

    {{-- Header Admin --}}
    <header class="sticky top-0 z-30 bg-neutral text-neutral-content shadow-sm">
        <div class="max-w-3xl mx-auto px-4 h-14 flex items-center justify-between">
            <div class="flex items-center gap-2 font-bold text-base">
                <span>⚙️</span>
                <span>Admin Warung Kangkin</span>
            </div>

            <div class="flex items-center gap-3 text-xs">
                <a href="{{ route('home') }}" wire:navigate class="link link-hover opacity-80">Lihat Toko</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-xs btn-ghost text-neutral-content">Keluar</button>
                </form>
            </div>
        </div>

        {{-- Navigasi Tunggal Panel Admin --}}
        <div class="bg-base-100 text-base-content border-b border-base-300">
            <div class="max-w-3xl mx-auto px-4 flex gap-2 py-2 overflow-x-auto no-scrollbar">
                <a
                    href="{{ route('admin.orders') }}"
                    wire:navigate
                    class="btn btn-sm rounded-xl {{ request()->routeIs('admin.orders') ? 'btn-primary' : 'btn-ghost' }}"
                >
                    📦 Pesanan Masuk
                </a>

                <a
                    href="{{ route('admin.products') }}"
                    wire:navigate
                    class="btn btn-sm rounded-xl {{ request()->routeIs('admin.products') ? 'btn-primary' : 'btn-ghost' }}"
                >
                    🏷️ Produk & Stok
                </a>

                <a
                    href="{{ route('admin.reports') }}"
                    wire:navigate
                    class="btn btn-sm rounded-xl {{ request()->routeIs('admin.reports') ? 'btn-primary' : 'btn-ghost' }}"
                >
                    📊 Laporan
                </a>

                <a
                    href="{{ route('admin.payments') }}"
                    wire:navigate
                    class="btn btn-sm rounded-xl {{ request()->routeIs('admin.payments') ? 'btn-primary' : 'btn-ghost' }}"
                >
                    💳 QRIS & Bank
                </a>

                <a
                    href="{{ route('admin.settings') }}"
                    wire:navigate
                    class="btn btn-sm rounded-xl {{ request()->routeIs('admin.settings') ? 'btn-primary' : 'btn-ghost' }}"
                >
                    ⚙️ Info Warung
                </a>

                @php
                    $flaggedReviewsCount = \App\Models\Review::where('moderation_status', 'flagged')->count();
                @endphp

                <a href="{{ route('admin.customers') }}" wire:navigate class="btn btn-xs rounded-xl {{ request()->routeIs('admin.customers') ? 'btn-primary font-bold' : 'btn-ghost' }}">
                    👥 Pelanggan
                </a>

                <a href="{{ route('admin.reviews') }}" wire:navigate class="btn btn-xs rounded-xl {{ request()->routeIs('admin.reviews') ? 'btn-primary font-bold' : 'btn-ghost' }} relative">
                    ⭐ Ulasan
                    @if ($flaggedReviewsCount > 0)
                        <span class="badge badge-warning badge-xs font-extrabold">{{ $flaggedReviewsCount }}</span>
                    @endif
                </a>
            </div>
        </div>
    </header>

    {{-- Konten Utama --}}
    <main class="max-w-3xl mx-auto px-4 pt-4">
        {{ $slot }}
    </main>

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
        class="fixed top-28 inset-x-0 z-50 flex justify-center px-4 pointer-events-none"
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