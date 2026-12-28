<div
    x-data
    data-cart-drawer
    data-count="{{ $cart['total_items'] }}"
    x-on:open-cart.window="$store.cart.open = true"
    x-on:keydown.escape.window="$store.cart.open = false"
>
    {{-- Lembar keranjang: dibuka langsung di browser tanpa menunggu server --}}
    <div x-cloak x-show="$store.cart.open" class="sheet" role="dialog" aria-modal="true" aria-label="Keranjang belanja" x-trap.noscroll="$store.cart.open">
        <div class="sheet-backdrop" x-on:click="$store.cart.open = false"></div>

        <div class="sheet-panel">
            <div class="sheet-handle"></div>
            <div class="sheet-head justify-between">
                <h2 class="sheet-title">Keranjang <span x-show="$store.cart.n > 0" x-text="'(' + $store.cart.n + ')'" style="display: none;" class="font-medium text-base-content/55"></span></h2>
                <button type="button" x-on:click="$store.cart.open = false" class="shop-iconbtn" aria-label="Tutup keranjang">
                    <x-shop.icon name="x" />
                </button>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5">
                {{-- Isi keranjang mengikuti angka terbaru di memori ($store.cart.n), bukan HTML lama dari cache navigasi.
                     Jadi tidak pernah muncul "keranjang kosong" sekilas saat data barunya masih dalam perjalanan. --}}
                @if (! empty($cart['items']))
                    <div class="divide-y divide-base-300" x-show="$store.cart.n > 0">
                        @foreach ($cart['items'] as $item)
                            <div wire:key="cart-item-{{ $item['unit_id'] }}" class="py-4">
                                <p class="text-sm font-semibold leading-snug">{{ $item['product_name'] }}</p>
                                <p class="mt-0.5 text-xs text-base-content/60">{{ $item['unit_name'] }}, Rp{{ number_format($item['price'], 0, ',', '.') }}</p>

                                <div class="mt-2.5 flex items-center justify-between gap-3">
                                    <p class="text-[15px] font-extrabold">Rp{{ number_format($item['subtotal'], 0, ',', '.') }}</p>

                                    <div class="flex items-center gap-1">
                                        <button
                                            type="button"
                                            wire:click="removeItem({{ $item['unit_id'] }})"
                                            class="mr-2 grid size-9 cursor-pointer place-items-center rounded-full text-base-content/45 active:bg-base-200"
                                            aria-label="Hapus {{ $item['product_name'] }}"
                                        >
                                            <x-shop.icon name="trash" />
                                        </button>
                                        <button
                                            type="button"
                                            wire:click="decrement({{ $item['unit_id'] }}, {{ $item['qty'] }})"
                                            wire:loading.attr="disabled"
                                            class="grid size-9 cursor-pointer place-items-center rounded-full border border-base-300 active:bg-base-200 disabled:opacity-50"
                                            aria-label="Kurangi jumlah"
                                        >
                                            <x-shop.icon name="minus" class="size-4" />
                                        </button>
                                        <span class="w-8 text-center text-sm font-bold tabular-nums">{{ $item['qty'] }}</span>
                                        <button
                                            type="button"
                                            wire:click="increment({{ $item['unit_id'] }})"
                                            wire:loading.attr="disabled"
                                            class="grid size-9 cursor-pointer place-items-center rounded-full border border-primary text-primary active:bg-accent/10 disabled:opacity-50"
                                            aria-label="Tambah jumlah"
                                        >
                                            <x-shop.icon name="plus" class="size-4" />
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div x-show="$store.cart.n > 0" style="display: none;" class="divide-y divide-base-300" aria-busy="true" aria-label="Memuat keranjang">
                        @foreach ([0, 1] as $placeholder)
                            <div class="py-4">
                                <div class="skeleton h-4 w-3/5 rounded-md"></div>
                                <div class="skeleton mt-2 h-3 w-2/5 rounded-md"></div>
                                <div class="mt-3 flex items-center justify-between">
                                    <div class="skeleton h-5 w-24 rounded-md"></div>
                                    <div class="skeleton h-9 w-28 rounded-full"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <div x-show="$store.cart.n === 0" style="display: none;">
                    <div class="py-12 text-center">
                            <span class="mx-auto mb-3 grid size-16 place-items-center rounded-full bg-accent/10 text-primary">
                                <x-shop.icon name="cart" class="size-8" />
                            </span>
                            <p class="font-extrabold">Keranjang masih kosong</p>
                            <p class="mt-1 text-sm text-base-content/60">Pilih kebutuhan harian dari katalog dulu.</p>
                            <a href="{{ route('home') }}" wire:navigate x-on:click="$store.cart.open = false" class="shop-btn shop-btn-primary mt-4">Mulai belanja</a>
                        </div>
                </div>
            </div>

            @if (! empty($cart['items']))
                <div x-show="$store.cart.n > 0" class="flex items-center gap-4 border-t border-base-300 px-5 py-3">
                    <div class="min-w-0 flex-1">
                        <p class="text-xs text-base-content/60">Total belanja</p>
                        <p class="text-lg font-extrabold leading-tight">Rp{{ number_format($cart['total_amount'], 0, ',', '.') }}</p>
                    </div>
                    <a href="{{ route('checkout') }}" wire:navigate x-on:click="$store.cart.open = false" class="shop-btn shop-btn-primary min-w-40">
                        Checkout
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>