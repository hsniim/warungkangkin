@php
    $storeSetting = \App\Models\StoreSetting::current();
    $initialCartCount = (int) (app(\App\Services\CartService::class)->getCart()['total_items'] ?? 0);

    $page = request()->route()?->getName();
    // Navigasi bawah hanya di halaman utama; halaman transaksi punya bar aksinya sendiri
    $showNav = in_array($page, ['home', 'products.index', 'orders.index', 'customer.account', 'customer.profile'], true);
    $isAdmin = auth()->check() && auth()->user()->isAdmin();

    // Jumlah pesanan aktif (belum dibayar, diproses, siap diambil) untuk badge pada tab Akun
    $orderBadge = ($showNav && ! $isAdmin) ? app(\App\Services\ActiveOrderService::class)->count() : 0;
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
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    data-theme="kangkin"
    data-page="{{ $page }}"
    data-cart-count="{{ $initialCartCount }}"
    class="min-h-dvh bg-base-200 text-base-content antialiased"
>

    {{-- Peringatan Otomatis Saat Sinyal / Internet Putus --}}
    <div wire:offline class="fixed inset-x-0 top-0 z-[90] bg-error px-4 py-2 text-center text-xs font-bold text-error-content">
        Koneksi internet terputus. Tunggu sinyal kembali sebelum melanjutkan transaksi.
    </div>

    {{-- Header desktop (md ke atas); ponsel memakai bar halaman dan navigasi bawah --}}
    <x-shop.desktop-header :page="$page" :is-admin="$isAdmin" :order-badge="$orderBadge" />

    {{-- Konten Utama --}}
    <main class="{{ $showNav ? 'pb-24 md:pb-10' : '' }}">
        {{ $slot }}
    </main>

    {{-- Keranjang Belanja --}}
    <livewire:cart-drawer />

    {{-- Navigasi Bawah Pelanggan --}}
    @if ($showNav)
        <x-shop.bottom-nav :page="$page" :is-admin="$isAdmin" :order-badge="$orderBadge" />
    @endif

    @persist('toast')
        <x-shop.toast />
    @endpersist

    <x-shop.confirm />
    <x-shop.photo-viewer />

</body>
</html>