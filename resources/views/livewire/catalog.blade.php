@php
    $sorts = ['' => 'Urutan nama', 'terlaris' => 'Paling laris', 'termurah' => 'Termurah', 'termahal' => 'Termahal', 'terbaru' => 'Terbaru'];
@endphp

<div>
    {{-- Judul ikut tergulir (ditinggalkan saat scroll); hanya kolom cari dan tombol filter yang menempel --}}
    <div class="border-b border-base-300 bg-base-100 md:hidden">
        <div class="mx-auto flex max-w-5xl items-center gap-2 px-4 pb-3 pt-3">
            <a href="{{ route('home') }}" wire:navigate class="grid size-10 shrink-0 place-items-center rounded-xl bg-accent text-white" aria-label="Beranda">
                <x-shop.icon name="store" class="size-6" />
            </a>
            <div class="min-w-0 flex-1">
                <h1 class="truncate text-base font-extrabold leading-tight">Semua Produk</h1>
            </div>
            <x-shop.cart-button class="!hidden md:!grid" />
            <x-shop.top-actions class="-mr-2" />
        </div>
    </div>

        @php
            $sortLabels = $sorts;
            $categoryOptions = collect([['label' => 'Semua kategori', 'click' => "\$wire.\$set('category', '')", 'active' => $category === '', 'default' => true]])
                ->concat($categories->map(fn ($cat) => [
                    'label' => trim($cat->icon . ' ' . $cat->name),
                    'click' => "\$wire.\$set('category', '" . $cat->slug . "')",
                    'active' => $category === $cat->slug,
                ]));
            $sortOptions = collect($sortLabels)->map(fn ($label, $value) => [
                'label' => $label,
                'click' => "\$wire.\$set('sort', '" . $value . "')",
                'active' => $sort === (string) $value,
                'default' => $value === '',
            ])->values();
            $extraOptions = collect([
                ['label' => 'Stok tersedia', 'click' => "\$wire.toggleStock()", 'active' => $stock === 'tersedia'],
                ['label' => 'Hemat beli banyak', 'click' => "\$wire.toggleSaving()", 'active' => $saving === '1'],
                ['label' => 'Serba < Rp5.000', 'click' => "\$wire.toggleCheap()", 'active' => $maxPrice === '5000'],
            ]);
            $activeFilters = collect()
                ->when($category !== '', fn ($c) => $c->push(['label' => $categories->firstWhere('slug', $category)->name ?? 'Kategori', 'clear' => "category"]))
                ->when($sort !== '', fn ($c) => $c->push(['label' => $sortLabels[$sort] ?? $sort, 'clear' => "sort"]))
                ->when($stock === 'tersedia', fn ($c) => $c->push(['label' => 'Stok tersedia', 'clear' => "stock"]))
                ->when($saving === '1', fn ($c) => $c->push(['label' => 'Hemat beli banyak', 'clear' => "saving"]))
                ->when($maxPrice !== '', fn ($c) => $c->push(['label' => $maxPrice === '5000' ? 'Serba < Rp5.000' : 'Maks Rp' . number_format((int) $maxPrice, 0, ',', '.'), 'clear' => "maxPrice"]));
        @endphp

    <x-shop.store-notice :info="$slotInfo" />

    <header class="sticky top-0 z-[35] border-b border-base-300 bg-base-100 md:top-16">
        <div class="mx-auto max-w-5xl space-y-2.5 px-4 pb-2.5 pt-2.5 xl:max-w-7xl md:space-y-0 md:py-2.5">
            {{-- Di desktop pencarian ada di header atas --}}
            <div class="relative md:hidden" x-data="{ open: false }" x-on:focusin="open = true" x-on:focusout="if (! $el.contains($event.relatedTarget)) open = false" x-on:keydown.escape="open = false; $refs.q.blur()">
            <label class="relative z-40 flex h-11 items-center gap-2.5 rounded-full border border-base-300 bg-base-200 px-4 transition focus-within:border-accent focus-within:bg-base-100">
                <span class="sr-only">Cari barang</span>
                <x-shop.icon name="search" class="size-5 text-base-content/50" wire:loading.remove wire:target="search" />
                <span wire:loading wire:target="search" class="loading loading-spinner loading-sm text-accent"></span>
                <input
                    type="search"
                    x-ref="q"
                    wire:model.live.debounce.300ms="search"
                    enterkeyhint="search"
                    maxlength="80"
                    x-on:keydown.enter="$el.blur()"
                    placeholder="Cari beras, telur, minyak..."
                    class="min-w-0 flex-1 bg-transparent text-base outline-none placeholder:text-base-content/45"
                />
            </label>

            {{-- Pencarian populer: hanya muncul saat kolom cari sedang dipakai, jadi tidak memakan ruang --}}
            @if (count($popularSearches) > 0)
                <div x-show="open" x-cloak x-on:pointerdown.prevent="open = false; $refs.q.blur()" x-on:click.prevent.stop class="fixed inset-0 z-30" aria-hidden="true"></div>
                <div x-show="open" x-cloak x-on:mousedown.prevent class="absolute inset-x-0 top-full z-40 mt-2 rounded-2xl border border-base-300 bg-base-100 p-3 shadow-lg">
                    <p class="mb-2 text-xs font-semibold text-base-content/55">Pencarian populer</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($popularSearches as $term)
                            <button type="button" wire:key="pop-{{ $loop->index }}" x-on:click="open = false; $wire.useTerm($el.dataset.term); document.activeElement?.blur()" data-term="{{ $term }}" class="shop-chip">{{ $term }}</button>
                        @endforeach
                    </div>
                </div>
            @endif
            </div>

            {{-- Kategori memakai teks; urutan dan filter cukup ikon agar baris tetap ringkas --}}
            <div class="flex items-center gap-2">
                <x-shop.dropdown label="Kategori" title="Pilih kategori" :options="$categoryOptions" :show-summary="false" :fill="true" class="min-w-0 flex-1 md:flex-none" />
                <x-shop.dropdown label="Urutan" icon="sort" title="Urutkan barang" :options="$sortOptions" :show-summary="false" :icon-only="true" />
                <x-shop.dropdown label="Filter" icon="sliders" title="Filter barang" :options="$extraOptions" :multiple="true" :show-summary="false" :icon-only="true" />
            </div>
        </div>
    </header>

    <div class="mx-auto max-w-5xl xl:max-w-7xl">
        @if ($activeFilters->isNotEmpty())
            <div class="border-b border-base-300 bg-base-100 px-4 py-2.5">
                {{-- Penanda filter yang sedang aktif, bisa dilepas satu per satu --}}
                <div class="flex flex-wrap items-center gap-1.5" aria-label="Filter aktif">
                    @foreach ($activeFilters as $f)
                        <button type="button" wire:key="active-{{ $f['clear'] }}" wire:click="$set('{{ $f['clear'] }}', '')" class="inline-flex h-7 cursor-pointer items-center gap-1 rounded-full bg-accent/10 pl-2.5 pr-1.5 text-xs font-bold text-primary active:bg-accent/20" aria-label="Lepas filter {{ $f['label'] }}">
                            {{ $f['label'] }}
                            <x-shop.icon name="x" class="size-3.5" />
                        </button>
                    @endforeach
                </div>
            </div>
        @endif

        <section class="px-3 pt-4 sm:px-4 lg:pb-4" wire:loading.class="opacity-50" wire:target="search, category, selectCategory, sort, maxPrice, saving, stock, toggleStock, toggleSaving, toggleCheap, resetFilters, useTerm">
            <div class="mb-3 flex items-baseline justify-between gap-3 px-1">
                <h2 class="shop-title truncate">
                    @if (trim($search) !== '')
                        Hasil untuk “{{ trim($search) }}”
                    @else
                        {{ $category === '' ? 'Semua barang' : ($categories->firstWhere('slug', $category)->name ?? 'Barang') }}
                    @endif
                </h2>
                <span class="flex shrink-0 items-center gap-3 text-xs text-base-content/55">
                    {{ $products->count() }}{{ $hasMore ? '+' : '' }} barang
                    @if ($hasFilters)
                        <button type="button" wire:click="resetFilters" class="cursor-pointer font-bold text-primary">Reset filter</button>
                    @endif
                </span>
            </div>

            @if ($products->isEmpty())
                <div class="rounded-2xl bg-base-100 px-6 py-12 text-center">
                    <span class="mx-auto mb-3 grid size-16 place-items-center rounded-full bg-base-200 text-base-content/50">
                        <x-shop.icon name="search" class="size-8" />
                    </span>
                    <p class="font-extrabold">Barang tidak ditemukan</p>
                    <p class="mt-1 text-sm text-base-content/60">Coba kata kunci lain atau longgarkan filter.</p>
                    @if ($hasFilters)
                        <button type="button" class="shop-btn shop-btn-outline shop-btn-sm mt-4" wire:click="resetFilters">Lihat semua barang</button>
                    @endif
                </div>
                <x-shop.request-item-card :term="$search" class="mt-3" />
            @else
                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3 lg:grid-cols-5 xl:grid-cols-6">
                    @foreach ($products as $product)
                        <x-shop.product-card :product="$product" wire:key="prod-{{ $product->id }}" />
                    @endforeach
                </div>

                @if ($hasMore)
                    <div class="mt-5 flex justify-center">
                        <button type="button" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore" class="shop-btn shop-btn-outline">
                            <span wire:loading.remove wire:target="loadMore">Muat lebih banyak</span>
                            <span wire:loading wire:target="loadMore" class="loading loading-spinner loading-sm"></span>
                        </button>
                    </div>
                @endif

                @unless ($hasMore)
                    <x-shop.request-item-card :term="$search" class="mt-5" />
                @endunless
            @endif
        </section>
    </div>
</div>