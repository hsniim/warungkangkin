{{-- Header desktop (md ke atas): identitas warung, pencarian, navigasi teks, keranjang, notifikasi, hubungi admin.
     Di ponsel header ini disembunyikan; navigasi bawah dan bar halaman yang dipakai. --}}
@props(['page' => null, 'isAdmin' => false, 'orderBadge' => 0])

@php
    $storeSetting = \App\Models\StoreSetting::current();
    $popularSearches = (array) config('warung.popular_searches', []);
    $accountActive = in_array($page, ['customer.account', 'customer.profile', 'orders.index', 'orders.show'], true);
    $link = fn (bool $active) => 'relative inline-flex h-10 items-center gap-1.5 rounded-full px-2.5 text-sm lg:px-4 font-bold transition hover:bg-base-200 ' . ($active ? 'text-primary' : 'text-base-content/75');
@endphp

<header class="sticky top-0 z-[36] hidden h-16 border-b border-base-300 bg-base-100 md:block" data-desktop-header>
    <div class="mx-auto flex h-full max-w-5xl items-center gap-3 px-4 xl:max-w-7xl xl:gap-5">
        <a href="{{ route('home') }}" wire:navigate class="flex shrink-0 items-center gap-2.5" aria-label="Beranda {{ $storeSetting->store_name }}">
            <span class="grid size-10 place-items-center rounded-xl bg-accent text-white">
                <x-shop.icon name="store" class="size-6" />
            </span>
            <span class="hidden max-w-44 truncate text-base font-extrabold leading-tight lg:inline xl:max-w-64">{{ $storeSetting->store_name }}</span>
        </a>

        <form
            action="{{ route('products.index') }}"
            method="GET"
            role="search"
            class="min-w-0 flex-1 md:min-w-24"
            x-data="{ open: false }"
            x-on:focusin="open = true"
            x-on:focusout="if (! $el.contains($event.relatedTarget)) open = false"
            x-on:keydown.escape="open = false; $refs.q.blur()"
            x-on:submit.prevent="open = false; $refs.q.blur(); const q = $refs.q.value.trim(); Livewire.navigate($el.action + (q ? '?q=' + encodeURIComponent(q) : ''))"
        >
            <div class="relative mx-auto max-w-xl">
            <label class="relative z-40 flex h-11 items-center gap-2.5 rounded-full border border-base-300 bg-base-200 px-4 transition focus-within:border-accent focus-within:bg-base-100">
                <span class="sr-only">Cari barang</span>
                <x-shop.icon name="search" class="size-5 shrink-0 text-base-content/50" />
                <input
                    type="search"
                    name="q"
                    x-ref="q"
                    value="{{ $page === 'products.index' ? e(mb_substr((string) request('q'), 0, 80)) : '' }}"
                    enterkeyhint="search"
                    maxlength="80"
                    autocomplete="off"
                    placeholder="Cari beras, telur, minyak..."
                    class="min-w-0 flex-1 bg-transparent text-sm outline-none placeholder:text-base-content/45"
                />
            </label>

            @if (count($popularSearches) > 0)
                {{-- Penutup transparan: klik di luar hanya menutup saran, tidak membuka produk di belakangnya --}}
                <div x-show="open" x-cloak x-on:pointerdown.prevent="open = false; $refs.q.blur()" x-on:click.prevent.stop class="fixed inset-0 z-30" aria-hidden="true"></div>
                <div x-show="open" x-cloak x-on:mousedown.prevent class="absolute inset-x-0 top-full z-40 mt-2 rounded-2xl border border-base-300 bg-base-100 p-4 shadow-lg">
                    <p class="mb-2.5 text-xs font-semibold text-base-content/55">Pencarian populer</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($popularSearches as $term)
                            <a href="{{ route('products.index', ['q' => $term]) }}" wire:navigate class="shop-chip">{{ $term }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
            </div>
        </form>

        <nav class="flex shrink-0 items-center" aria-label="Navigasi utama">
            <a href="{{ route('home') }}" wire:navigate class="{{ $link($page === 'home') }}" @if ($page === 'home') aria-current="page" @endif>Beranda</a>
            <a href="{{ route('products.index') }}" wire:navigate class="{{ $link($page === 'products.index') }}" @if ($page === 'products.index') aria-current="page" @endif>Produk</a>
            @auth
                @if ($isAdmin)
                    <a href="{{ route('admin.orders') }}" class="{{ $link(false) }}">Panel Admin</a>
                @else
                    <a href="{{ route('orders.index') }}" wire:navigate class="{{ $link($page === 'orders.index') }}" @if ($page === 'orders.index') aria-current="page" @endif>Pesanan</a>
                    <a href="{{ route('customer.account') }}" wire:navigate class="{{ $link(in_array($page, ['customer.account', 'customer.profile'], true)) }}" @if ($orderBadge > 0) aria-label="Akun, {{ $orderBadge }} pesanan aktif" @endif>
                        Akun
                        @if ($orderBadge > 0)
                            <span class="grid h-[18px] min-w-[18px] place-items-center rounded-full bg-error px-1 text-[10px] font-extrabold text-error-content">{{ $orderBadge > 99 ? '99+' : $orderBadge }}</span>
                        @endif
                    </a>
                @endif
            @else
                <a href="{{ route('orders.index') }}" wire:navigate class="{{ $link($page === 'orders.index') }}" @if ($page === 'orders.index') aria-current="page" @endif>Pesanan</a>
                <a href="{{ route('customer.login') }}" wire:navigate class="{{ $link($page === 'customer.login') }}">Masuk</a>
            @endauth
        </nav>

        <div class="flex shrink-0 items-center border-l border-base-300 pl-2">
            <x-shop.cart-button />
            <x-shop.top-actions />
        </div>
    </div>
</header>