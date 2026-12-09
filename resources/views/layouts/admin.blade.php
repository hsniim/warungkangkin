<!DOCTYPE html>
<html lang="id" data-theme="emerald">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>{{ $title ?? 'Admin — Warung Kangkin' }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-base-200 text-base-content min-h-screen antialiased pb-10">

    {{-- Top Bar Admin --}}
    <header class="sticky top-0 z-30 bg-neutral text-neutral-content shadow-sm">
        <div class="max-w-3xl mx-auto px-4 h-14 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-xl">⚙️</span>
                <span class="font-bold text-base tracking-tight">Admin Warung Kangkin</span>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}" wire:navigate class="btn btn-xs btn-ghost text-neutral-content/80">
                    Lihat Toko
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-xs btn-error text-error-content">
                        Keluar
                    </button>
                </form>
            </div>
        </div>

        {{-- Sub-navigasi Menu Admin --}}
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
                    href="{{ route('admin.payments') }}"
                    wire:navigate
                    class="btn btn-sm rounded-xl {{ request()->routeIs('admin.payments') ? 'btn-primary' : 'btn-ghost' }}"
                >
                    💳 QRIS & Bank
                </a>
            </div>
    </header>

    {{-- Konten Utama Admin --}}
    <main class="max-w-3xl mx-auto px-4 pt-4">
        {{ $slot }}
    </main>

    {{-- Notifikasi Toast --}}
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
                this.timer = setTimeout(() => { this.show = false }, 2600);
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