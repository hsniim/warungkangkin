@php
    $storeSetting = \App\Models\StoreSetting::current();
    $flaggedReviewsCount = \App\Models\Review::where('moderation_status', 'flagged')->count();
    $page = request()->route()?->getName();
    $waHealth = app(\App\Services\WhatsAppGatewayService::class)->getHealthSummary();

    $menu = [
        'admin.orders' => ['Pesanan', 'receipt'],
        'admin.products' => ['Produk & stok', 'box'],
        'admin.reports' => ['Laporan', 'chart'],
        'admin.customers' => ['Pelanggan', 'users'],
        'admin.reviews' => ['Ulasan', 'star'],
        'admin.payments' => ['QRIS & bank', 'card'],
        'admin.banners' => ['Banner', 'image'],
        'admin.settings' => ['Info warung', 'store'],
    ];
    // Rute lama "payment-settings" membuka halaman yang sama dengan "payments"
    $active = $page === 'admin.payment-settings' ? 'admin.payments' : $page;
    $primary = ['admin.orders' => 'Pesanan', 'admin.products' => 'Produk', 'admin.reports' => 'Laporan'];
    $inMore = ! array_key_exists($active, $primary);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <title>{{ $title ?? ($menu[$active][0] ?? 'Panel') . ' — Admin ' . $storeSetting->store_name }}</title>
    <link rel="manifest" href="/manifest.json">
    <link rel="icon" href="/icon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-theme="kangkin" data-admin class="min-h-dvh bg-base-200 text-base-content antialiased" x-data="{ more: false }" x-on:keydown.escape.window="more = false">

    <div wire:offline class="fixed inset-x-0 top-0 z-[90] bg-error px-4 py-2 text-center text-xs font-bold text-error-content">
        Koneksi internet terputus. Pembaruan otomatis dijeda sampai sinyal kembali.
    </div>

    {{-- Menu samping (layar lebar) --}}
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col border-r border-base-300 bg-base-100 lg:flex">
        <div class="flex items-center gap-2.5 px-4 py-4">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-accent text-white"><x-shop.icon name="store" class="size-6" /></span>
            <div class="min-w-0">
                <p class="truncate text-sm font-extrabold">{{ $storeSetting->store_name }}</p>
                <p class="text-xs text-base-content/55">Panel pemilik</p>
            </div>
        </div>

        <nav class="flex-1 space-y-1 overflow-y-auto px-3" aria-label="Menu admin">
            @foreach ($menu as $route => [$label, $icon])
                <a href="{{ route($route) }}" wire:navigate class="flex h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold {{ $active === $route ? 'bg-accent/12 text-primary' : 'hover:bg-base-200' }}" @if ($active === $route) aria-current="page" @endif>
                    <x-shop.icon :name="$icon" />
                    <span class="flex-1">{{ $label }}</span>
                    @if ($route === 'admin.reviews' && $flaggedReviewsCount > 0)
                        <span class="shop-pill bg-warning text-warning-content">{{ $flaggedReviewsCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="space-y-1 border-t border-base-300 p-3">
            <a href="{{ route('home') }}" wire:navigate class="flex h-11 items-center gap-3 rounded-xl px-3 text-sm font-semibold hover:bg-base-200">
                <x-shop.icon name="eye" /> Lihat toko
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex h-11 w-full cursor-pointer items-center gap-3 rounded-xl px-3 text-sm font-semibold text-error hover:bg-error/8">
                    <x-shop.icon name="logout" /> Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="lg:pl-60">
        <header class="sticky top-0 z-20 border-b border-base-300 bg-base-100">
            <div class="mx-auto flex h-14 max-w-5xl items-center gap-3 px-4 lg:h-16 lg:max-w-[90rem] lg:px-8">
                <h1 class="min-w-0 flex-1 truncate text-lg font-extrabold">{{ $menu[$active][0] ?? 'Panel admin' }}</h1>
                <a
                    href="{{ route('admin.settings') }}"
                    wire:navigate
                    x-data="{ open: @js((bool) $storeSetting->is_open) }"
                    x-on:store-status.window="open = $event.detail.open"
                    class="shop-pill gap-1.5 !py-1.5"
                    :class="open ? 'bg-accent/12 text-primary' : 'bg-error/10 text-error'"
                >
                    <span class="size-1.5 rounded-full bg-current"></span>
                    <span x-text="open ? 'Warung buka' : 'Warung tutup'">{{ $storeSetting->is_open ? 'Warung buka' : 'Warung tutup' }}</span>
                </a>
                <a href="{{ route('home') }}" wire:navigate class="shop-iconbtn -mr-2 lg:hidden" aria-label="Lihat toko">
                    <x-shop.icon name="eye" class="size-6" />
                </a>
            </div>
        </header>

        <main class="mx-auto max-w-5xl px-3 pb-28 pt-3 sm:px-4 lg:max-w-[90rem] lg:px-8 lg:pb-10 lg:pt-6">
            @if (in_array($waHealth['status'] ?? '', ['down', 'degraded'], true))
                <div role="alert" class="mb-3 flex gap-2.5 rounded-2xl bg-warning/15 px-4 py-3 text-[13px] text-warning-content">
                    <x-shop.icon name="alert" />
                    <div class="min-w-0">
                        <p class="font-extrabold">Verifikasi WhatsApp sedang bermasalah</p>
                        <p class="mt-0.5">Verifikasi WA otomatis dialihkan ke mode fallback: pembeli tetap bisa memesan dengan batas bayar di warung untuk nomor belum terverifikasi.</p>
                        @if (! empty($waHealth['last_error']))
                            <p class="mt-1 text-xs [overflow-wrap:anywhere]">Galat terakhir: {{ $waHealth['last_error'] }}</p>
                        @endif
                    </div>
                </div>
            @endif

            {{ $slot }}
        </main>
    </div>

    {{-- Navigasi bawah (ponsel) --}}
    <nav data-bottomnav class="fixed inset-x-0 bottom-0 z-30 border-t border-base-300 bg-base-100 lg:hidden" style="padding-bottom: env(safe-area-inset-bottom)" aria-label="Menu admin">
        <div class="mx-auto grid h-16 max-w-xl grid-cols-4 text-[11px] font-semibold">
            @foreach ($primary as $route => $label)
                <a href="{{ route($route) }}" wire:navigate class="flex flex-col items-center justify-center gap-1 {{ $active === $route ? 'text-primary' : 'text-base-content/55' }}">
                    <x-shop.icon :name="$menu[$route][1]" class="size-6" />
                    {{ $label }}
                </a>
            @endforeach
            <button type="button" x-on:click="more = true" class="flex cursor-pointer flex-col items-center justify-center gap-1 {{ $inMore ? 'text-primary' : 'text-base-content/55' }}">
                <span class="relative">
                    <x-shop.icon name="grid" class="size-6" />
                    @if ($flaggedReviewsCount > 0)
                        <span class="absolute -right-1 -top-1 size-2.5 rounded-full border-2 border-base-100 bg-warning"></span>
                    @endif
                </span>
                Lainnya
            </button>
        </div>
    </nav>

    {{-- Menu lainnya (ponsel) --}}
    <div x-cloak x-show="more" class="sheet lg:!hidden" role="dialog" aria-modal="true" aria-label="Menu lainnya" x-trap.noscroll="more">
        <div class="sheet-backdrop" x-on:click="more = false"></div>
        <div class="sheet-panel">
            <div class="sheet-handle"></div>
            <div class="sheet-head">
                <h2 class="sheet-title min-w-0 flex-1">Menu lainnya</h2>
                <button type="button" x-on:click="more = false" class="shop-iconbtn" aria-label="Tutup">
                    <x-shop.icon name="x" />
                </button>
            </div>
            <div class="min-h-0 overflow-y-auto">
            <div class="grid grid-cols-4 gap-y-4 px-3 py-5">
                @foreach (array_diff_key($menu, $primary) as $route => [$label, $icon])
                    <a href="{{ route($route) }}" wire:navigate class="flex flex-col items-center gap-1.5 text-center text-[11px] font-semibold leading-tight">
                        <span class="relative grid size-13 place-items-center rounded-2xl {{ $active === $route ? 'bg-accent/15 text-primary' : 'bg-base-200' }}">
                            <x-shop.icon :name="$icon" class="size-6" />
                            @if ($route === 'admin.reviews' && $flaggedReviewsCount > 0)
                                <span class="absolute -right-1 -top-1 grid h-[18px] min-w-[18px] place-items-center rounded-full bg-warning px-1 text-[10px] font-extrabold text-warning-content">{{ $flaggedReviewsCount }}</span>
                            @endif
                        </span>
                        {{ $label }}
                    </a>
                @endforeach
            </div>
            <x-shop.install-app class="px-4 pb-4" />
            </div>
            <form method="POST" action="{{ route('logout') }}" class="sheet-foot">
                @csrf
                <button type="submit" class="shop-btn text-error">
                    <x-shop.icon name="logout" /> Keluar
                </button>
            </form>
        </div>
    </div>

    @persist('toast')
        <x-shop.toast />
    @endpersist

    <x-shop.confirm />
    <x-shop.photo-viewer />

</body>
</html>