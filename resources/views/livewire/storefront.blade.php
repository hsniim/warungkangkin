@php
    $storeSetting = \App\Models\StoreSetting::current();
@endphp

<div>
    {{-- Header: identitas warung + pencarian yang selalu terjangkau --}}
    <header class="sticky top-0 z-30 border-b border-base-300 bg-base-100">
        <div class="mx-auto max-w-5xl px-4 pb-3 pt-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}" wire:navigate class="grid size-10 shrink-0 place-items-center rounded-xl bg-accent text-white" aria-label="Beranda">
                    <x-shop.icon name="store" class="size-6" />
                </a>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[15px] font-extrabold leading-tight">{{ $storeSetting->store_name }}</p>
                    <p class="truncate text-xs text-base-content/60">
                        <span class="font-bold {{ $storeSetting->is_open ? 'text-primary' : 'text-error' }}">{{ $storeSetting->is_open ? 'Buka' : 'Tutup' }}</span>
                        {{ $storeSetting->open_time }}–{{ $storeSetting->close_time }} WIB, ambil di warung
                    </p>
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

                <x-shop.cart-button />
            </div>

            <label class="mt-2.5 flex h-11 items-center gap-2.5 rounded-full border border-base-300 bg-base-200 px-4 transition focus-within:border-accent focus-within:bg-base-100">
                <span class="sr-only">Cari barang</span>
                <x-shop.icon name="search" class="size-5 text-base-content/50" wire:loading.remove wire:target="search" />
                <span wire:loading wire:target="search" class="loading loading-spinner loading-sm text-accent"></span>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    enterkeyhint="search"
                    x-on:keydown.enter="$el.blur()"
                    placeholder="Cari beras, telur, minyak..."
                    class="min-w-0 flex-1 bg-transparent text-base outline-none placeholder:text-base-content/45"
                />
            </label>
        </div>
    </header>

    <div class="mx-auto max-w-5xl">
        {{-- Banner Status Operasional Warung --}}
        @if (! empty($slotInfo['status_banner']))
            <div class="flex items-start gap-2.5 bg-warning/15 px-4 py-3 text-[13px] font-medium text-warning-content sm:mx-4 sm:mt-3 sm:rounded-2xl">
                <x-shop.icon name="clock" />
                <p>{{ $slotInfo['status_banner'] }}</p>
            </div>
        @endif

        {{-- Kategori --}}
        <div class="bg-base-100 sm:mx-4 sm:mt-3 sm:rounded-2xl">
            <div class="no-scrollbar flex gap-1 overflow-x-auto px-2 py-3">
                @php
                    $tiles = collect([(object) ['slug' => '', 'name' => 'Semua', 'icon' => '🛍️']])->concat($categories);
                @endphp
                @foreach ($tiles as $cat)
                    <button
                        type="button"
                        wire:key="cat-{{ $cat->slug ?: 'all' }}"
                        wire:click="selectCategory('{{ $cat->slug }}')"
                        aria-pressed="{{ $category === $cat->slug ? 'true' : 'false' }}"
                        class="flex w-[76px] shrink-0 cursor-pointer flex-col items-center gap-1.5 rounded-xl py-1 transition active:scale-95"
                    >
                        <span class="grid size-13 place-items-center rounded-2xl border-2 text-2xl transition {{ $category === $cat->slug ? 'border-accent bg-accent/12' : 'border-transparent bg-base-200' }}">
                            {{ $cat->icon }}
                        </span>
                        <span class="line-clamp-2 text-center text-[11px] leading-tight {{ $category === $cat->slug ? 'font-extrabold text-primary' : 'font-medium text-base-content/75' }}">
                            {{ $cat->name }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Katalog Produk --}}
        <section class="px-3 pt-4 sm:px-4" wire:loading.class="opacity-50" wire:target="search, selectCategory">
            <div class="mb-3 flex items-baseline justify-between gap-3 px-1">
                <h2 class="shop-title truncate">
                    @if (trim($search) !== '')
                        Hasil untuk “{{ trim($search) }}”
                    @else
                        {{ $category === '' ? 'Semua barang' : ($categories->firstWhere('slug', $category)->name ?? 'Barang') }}
                    @endif
                </h2>
                <span class="shrink-0 text-xs text-base-content/55">{{ $products->count() }} barang</span>
            </div>

            @if ($products->isEmpty())
                <div class="rounded-2xl bg-base-100 px-6 py-12 text-center">
                    <span class="mx-auto mb-3 grid size-16 place-items-center rounded-full bg-base-200 text-base-content/50">
                        <x-shop.icon name="search" class="size-8" />
                    </span>
                    <p class="font-extrabold">Barang tidak ditemukan</p>
                    <p class="mt-1 text-sm text-base-content/60">Coba kata kunci lain atau lihat semua barang.</p>
                    <button type="button" class="shop-btn shop-btn-outline shop-btn-sm mt-4" wire:click="$set('search', ''); $set('category', '')">
                        Lihat semua barang
                    </button>
                </div>
            @else
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3 lg:grid-cols-5">
                    @foreach ($products as $product)
                        @php
                            $defaultUnit = $product->units->firstWhere('is_default', true) ?? $product->units->first();
                            $stockForUnit = ($defaultUnit && $defaultUnit->conversion_qty > 0)
                                ? (int) floor($product->stock_qty / $defaultUnit->conversion_qty)
                                : 0;
                            $soldOut = $product->stock_qty <= 0;
                            $url = route('products.show', ['product' => $product->slug]);
                        @endphp

                        <article wire:key="prod-{{ $product->id }}" class="flex flex-col overflow-hidden rounded-2xl border border-base-300 bg-base-100">
                            <a href="{{ $url }}" wire:navigate class="flex flex-1 flex-col active:opacity-80">
                                <div class="relative grid aspect-square place-items-center overflow-hidden bg-base-200">
                                    @if ($product->image_path)
                                        <img src="{{ asset('storage/' . $product->image_path) }}" alt="" class="size-full object-cover {{ $soldOut ? 'grayscale' : '' }}" loading="lazy" decoding="async">
                                    @else
                                        <span class="text-5xl {{ $soldOut ? 'opacity-40 grayscale' : '' }}">{{ $product->category->icon ?? '📦' }}</span>
                                    @endif

                                    @if ($soldOut)
                                        <span class="absolute inset-x-0 bottom-0 bg-black/65 py-1.5 text-center text-xs font-bold text-white">Stok habis</span>
                                    @endif
                                </div>

                                <div class="flex flex-1 flex-col px-2.5 pb-2 pt-2.5">
                                    <h3 class="line-clamp-2 min-h-[2.5em] text-[13px] font-medium leading-tight">{{ $product->name }}</h3>
                                    <p class="mt-1.5 text-base font-extrabold leading-tight">
                                        Rp{{ number_format($defaultUnit?->price ?? 0, 0, ',', '.') }}
                                    </p>
                                    <p class="mt-0.5 truncate text-[11px] text-base-content/55">
                                        per {{ $defaultUnit?->unit_name }}@if ($product->units->count() > 1), {{ $product->units->count() }} pilihan @endif
                                    </p>

                                    <p class="mt-1.5 flex items-center gap-1 text-[11px] text-base-content/60">
                                        @if (! $soldOut && $stockForUnit > 0 && $stockForUnit <= 5)
                                            <span class="font-bold text-error">Sisa {{ $stockForUnit }}</span>
                                        @elseif ($product->reviews_count > 0)
                                            <x-shop.icon name="star" :filled="true" class="size-3.5 text-warning" />
                                            <span class="font-semibold text-base-content/80">{{ number_format($product->reviews_avg_rating, 1, ',', '.') }}</span>
                                        @endif
                                        @if ($product->sold_count > 0)
                                            <span class="ml-auto">Terjual {{ $product->sold_count }}</span>
                                        @endif
                                    </p>
                                </div>
                            </a>

                            {{-- Tambah cepat: memakai aksi increment milik komponen keranjang --}}
                            <div class="px-2.5 pb-2.5">
                                @if ($soldOut || $stockForUnit <= 0)
                                    <a href="{{ $url }}" wire:navigate class="shop-btn shop-btn-quiet shop-btn-sm w-full">Lihat</a>
                                @else
                                    <button
                                        type="button"
                                        x-data="{ busy: false }"
                                        x-on:click="busy = true; try { await Livewire.getByName('cart-drawer')[0].increment({{ $defaultUnit->id }}) } finally { busy = false }"
                                        x-bind:disabled="busy"
                                        wire:offline.attr="disabled"
                                        class="shop-btn shop-btn-outline shop-btn-sm w-full gap-1"
                                        aria-label="Tambah {{ $product->name }} {{ $defaultUnit->unit_name }} ke keranjang"
                                    >
                                        <span x-show="! busy" class="inline-flex items-center gap-1"><x-shop.icon name="plus" class="size-4" /> Keranjang</span>
                                        <span x-cloak x-show="busy" class="loading loading-spinner loading-xs"></span>
                                    </button>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Ruang agar bar keranjang tidak menutupi barang terakhir --}}
        <div class="h-20"></div>
    </div>
</div>