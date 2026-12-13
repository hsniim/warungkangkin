<div
    x-data
    x-on:open-cart.window="$store.cart.open = true"
    x-on:keydown.escape.window="$store.cart.open = false"
>
    {{-- Bar keranjang melayang (beranda), seperti pesan-antar makanan --}}
    @if ($cart['total_items'] > 0)
        <div class="cart-bar pointer-events-none fixed inset-x-0 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-30 px-3 md:bottom-5">
            <button
                type="button"
                x-on:click="$store.cart.open = true"
                class="pointer-events-auto mx-auto flex h-14 w-full max-w-md cursor-pointer items-center gap-3 rounded-full bg-primary pl-5 pr-4 text-left text-primary-content shadow-lg shadow-black/20 transition active:scale-[0.98]"
            >
                <span class="min-w-0 flex-1">
                    <span class="block text-xs font-medium opacity-90">{{ $cart['total_items'] }} barang di keranjang</span>
                    <span class="block text-[15px] font-extrabold leading-tight">Rp{{ number_format($cart['total_amount'], 0, ',', '.') }}</span>
                </span>
                <span class="text-sm font-bold">Lihat</span>
                <x-shop.icon name="cart" />
            </button>
        </div>
    @endif

    {{-- Lembar keranjang: dibuka langsung di browser tanpa menunggu server --}}
    <div x-cloak x-show="$store.cart.open" class="sheet" role="dialog" aria-modal="true" aria-label="Keranjang belanja" x-trap.noscroll="$store.cart.open">
        <div class="sheet-backdrop" x-on:click="$store.cart.open = false"></div>

        <div class="sheet-panel">
            <div class="sheet-handle"></div>
            <div class="flex items-center justify-between gap-3 border-b border-base-300 py-2 pl-5 pr-3">
                <h2 class="text-base font-extrabold">Keranjang @if ($cart['total_items'] > 0)<span class="font-medium text-base-content/55">({{ $cart['total_items'] }})</span>@endif</h2>
                <button type="button" x-on:click="$store.cart.open = false" class="grid size-11 cursor-pointer place-items-center rounded-full active:bg-base-200" aria-label="Tutup keranjang">
                    <x-shop.icon name="x" />
                </button>
            </div>

            <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain px-5">
                <div class="divide-y divide-base-300">
                    @forelse ($cart['items'] as $item)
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
                    @empty
                        <div class="py-12 text-center">
                            <span class="mx-auto mb-3 grid size-16 place-items-center rounded-full bg-accent/10 text-primary">
                                <x-shop.icon name="cart" class="size-8" />
                            </span>
                            <p class="font-extrabold">Keranjang masih kosong</p>
                            <p class="mt-1 text-sm text-base-content/60">Pilih kebutuhan harian dari katalog dulu.</p>
                            <a href="{{ route('home') }}" wire:navigate x-on:click="$store.cart.open = false" class="shop-btn shop-btn-primary mt-4">Mulai belanja</a>
                        </div>
                    @endforelse
                </div>
            </div>

            @if (! empty($cart['items']))
                <div class="flex items-center gap-4 border-t border-base-300 px-5 py-3">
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