@php
    $storeSetting = \App\Models\StoreSetting::current();
@endphp

<div>
    {{-- Header: identitas warung + pencarian yang selalu terjangkau --}}
    <header class="sticky top-0 z-[35] border-b border-base-300 bg-base-100 md:hidden">
        <div class="mx-auto max-w-5xl px-4 pb-3 pt-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}" wire:navigate class="grid size-10 shrink-0 place-items-center rounded-xl bg-accent text-white" aria-label="Beranda">
                    <x-shop.icon name="store" class="size-6" />
                </a>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-base font-extrabold leading-tight">{{ $storeSetting->store_name }}</p>
                </div>

                <nav class="hidden items-center gap-1 text-sm font-semibold md:flex">
                    <a href="{{ route('orders.index') }}" wire:navigate class="rounded-full px-3 py-2 hover:bg-base-200">Pesanan</a>
                    @auth
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.orders') }}" class="rounded-full px-3 py-2 hover:bg-base-200">Panel Admin</a>
                        @else
                            <a href="{{ route('customer.account') }}" wire:navigate class="rounded-full px-3 py-2 hover:bg-base-200">Akun</a>
                        @endif
                    @else
                        <a href="{{ route('customer.login') }}" wire:navigate class="rounded-full px-3 py-2 hover:bg-base-200">Masuk</a>
                    @endauth
                </nav>

                <x-shop.cart-button class="!hidden md:!grid" />
                <x-shop.top-actions class="-mr-2" />
            </div>

            {{-- Pencarian membawa pembeli ke halaman Produk; chip populer muncul saat kolom diketuk --}}
            <form
                action="{{ route('products.index') }}"
                method="GET"
                role="search"
                class="relative mt-2.5"
                x-data="{ open: false }"
                x-on:focusin="open = true"
                x-on:focusout="if (! $el.contains($event.relatedTarget)) open = false"
                x-on:keydown.escape="open = false; $refs.q.blur()"
                x-on:submit.prevent="open = false; $refs.q.blur(); const q = $refs.q.value.trim(); Livewire.navigate($el.action + (q ? '?q=' + encodeURIComponent(q) : ''))"
            >
                <label class="relative z-40 flex h-11 items-center gap-2.5 rounded-full border border-base-300 bg-base-200 px-4 transition focus-within:border-accent focus-within:bg-base-100">
                    <span class="sr-only">Cari barang</span>
                    <x-shop.icon name="search" class="size-5 text-base-content/50" />
                    <input
                        type="search"
                        name="q"
                        x-ref="q"
                        enterkeyhint="search"
                        maxlength="80"
                        autocomplete="off"
                        placeholder="Cari beras, telur, minyak..."
                        class="min-w-0 flex-1 bg-transparent text-base outline-none placeholder:text-base-content/45"
                    />
                </label>

                @if (count($popularSearches) > 0)
                    {{-- Penutup transparan: klik di luar hanya menutup saran, tidak sampai membuka produk di belakangnya --}}
                    <div x-show="open" x-cloak x-on:pointerdown.prevent="open = false; $refs.q.blur()" x-on:click.prevent.stop class="fixed inset-0 z-30" aria-hidden="true"></div>
                    <div x-show="open" x-cloak x-on:mousedown.prevent class="absolute inset-x-0 top-full z-40 mt-2 rounded-2xl border border-base-300 bg-base-100 p-3 shadow-lg">
                        <p class="mb-2 text-xs font-semibold text-base-content/55">Pencarian populer</p>
                        <div class="flex flex-wrap gap-2">
                            @foreach ($popularSearches as $term)
                                <a href="{{ route('products.index', ['q' => $term]) }}" wire:navigate class="shop-chip">{{ $term }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </form>
        </div>
    </header>

    <div class="mx-auto max-w-5xl xl:max-w-7xl">
        {{-- Banner Status Operasional Warung --}}
        <x-shop.store-notice :info="$slotInfo" />

        {{-- Banner promo bergulir --}}
        <x-shop.banner-carousel :banners="$banners" :store-name="$storeSetting->store_name" />

        {{-- Beli Lagi: hanya tampil bila pembeli pernah memesan --}}
        @if ($recentUnits->isNotEmpty())
            <section class="mt-3 bg-base-100 py-3 sm:mx-4 sm:rounded-2xl lg:mt-4 lg:py-4" aria-label="Beli lagi">
                <div class="flex items-center justify-between gap-3 px-4">
                    <h2 class="text-[15px] font-extrabold">Beli Lagi</h2>
                    <button type="button" wire:click="addAllRecent" wire:loading.attr="disabled" wire:target="addAllRecent" aria-label="Masukkan semua barang Beli Lagi ke keranjang" class="inline-flex h-8 cursor-pointer items-center gap-1 text-[13px] font-bold text-primary disabled:opacity-50">
                        <x-shop.icon name="plus" class="size-4" /> Tambah semua
                    </button>
                </div>
                <div class="no-scrollbar mt-2.5 flex snap-x gap-2.5 overflow-x-auto scroll-px-4 px-4">
                    @foreach ($recentUnits as $unit)
                        <a wire:key="recent-{{ $unit->id }}" href="{{ route('products.show', ['product' => $unit->product->slug]) }}" wire:navigate class="w-28 shrink-0 snap-start rounded-xl border border-base-300 p-2 transition hover:border-accent/50 active:opacity-80 lg:w-36">
                            <span class="grid aspect-square place-items-center overflow-hidden rounded-lg bg-base-200 text-3xl">
                                @if ($unit->product->image_path)
                                    <img src="{{ asset('storage/' . $unit->product->image_path) }}" alt="" class="size-full object-cover" loading="lazy" decoding="async">
                                @else
                                    {{ $unit->product->category->icon ?? '📦' }}
                                @endif
                            </span>
                            <span class="mt-1.5 line-clamp-2 block text-xs font-medium leading-tight">{{ $unit->product->name }}</span>
                            <span class="mt-0.5 block text-[11px] text-base-content/55">{{ $unit->unit_name }}, Rp{{ number_format($unit->price, 0, ',', '.') }}</span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Pintasan: hanya tampil bila hasilnya benar-benar ada --}}
        @if ($home['chips']['bestseller'] || $home['chips']['cheap'] || $home['chips']['saving'])
            <div class="no-scrollbar flex gap-2 overflow-x-auto px-4 pt-3 lg:pt-4">
                @if ($home['chips']['bestseller'])
                    <a href="{{ route('products.index', ['urut' => 'terlaris']) }}" wire:navigate class="shop-chip">Terlaris</a>
                @endif
                @if ($home['chips']['cheap'])
                    <a href="{{ route('products.index', ['harga_maks' => 5000]) }}" wire:navigate class="shop-chip">Serba &lt; Rp5.000</a>
                @endif
                @if ($home['chips']['saving'])
                    <a href="{{ route('products.index', ['hemat' => 1]) }}" wire:navigate class="shop-chip">Hemat beli banyak</a>
                @endif
            </div>
        @endif

        {{-- Rak sorotan: sedikit produk per rak agar Beranda cepat dimuat --}}
        @if ($home['bestsellers']->isNotEmpty())
            <x-shop.product-shelf title="Paling Laris" :href="route('products.index', ['urut' => 'terlaris'])" :products="$home['bestsellers']" name="laris" />
        @endif

        @if ($home['newest']->isNotEmpty())
            <x-shop.product-shelf title="Baru Masuk" :href="route('products.index', ['urut' => 'terbaru'])" :products="$home['newest']" name="baru" />
        @endif

        @foreach ($home['categories'] as $shelf)
            <x-shop.product-shelf
                wire:key="shelf-{{ $shelf['category']->slug }}"
                :title="trim(($shelf['category']->icon ?? '') . ' ' . $shelf['category']->name)"
                :href="route('products.index', ['kategori' => $shelf['category']->slug])"
                :products="$shelf['products']"
                :name="'kat-' . $shelf['category']->slug"
            />
        @endforeach

        @if ($home['bestsellers']->isEmpty() && $home['newest']->isEmpty() && count($home['categories']) === 0)
            <div class="mx-4 mt-5 rounded-2xl bg-base-100 px-6 py-10 text-center">
                <p class="font-extrabold">Belum ada barang yang ditampilkan</p>
                <p class="mt-1 text-sm text-base-content/60">Lihat semua barang di halaman Produk.</p>
            </div>
        @endif

        <div class="mx-auto max-w-3xl space-y-3 px-4 pt-6 lg:space-y-5 lg:pt-8">
            <a href="{{ route('products.index') }}" wire:navigate class="shop-btn shop-btn-primary w-full lg:!flex lg:w-72 lg:mx-auto">Lihat Semua Produk</a>
            <x-shop.request-item-card />
        </div>
    </div>
</div>