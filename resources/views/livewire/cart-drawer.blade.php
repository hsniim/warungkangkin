<div>
    @if ($isOpen)
        <div class="fixed inset-0 z-50 flex flex-col justify-end bg-black/50 backdrop-blur-[1px]">
            {{-- Klik area gelap di luar kotak keranjang untuk menutup --}}
            <div class="flex-1" wire:click="$set('isOpen', false)"></div>

            {{-- Panel Bottom Sheet Keranjang --}}
            <div class="bg-base-100 w-full max-w-2xl mx-auto rounded-t-3xl shadow-2xl max-h-[85vh] flex flex-col">
                <div class="px-5 py-4 border-b border-base-200 flex items-center justify-between">
                    <div>
                        <h2 class="font-bold text-lg">Keranjang Belanja</h2>
                        <p class="text-xs text-base-content/60">Ambil langsung di Warung Kangkin</p>
                    </div>
                    <button type="button" wire:click="$set('isOpen', false)" class="btn btn-sm btn-circle btn-ghost">✕</button>
                </div>

                {{-- Daftar Barang dalam Keranjang --}}
                <div class="p-5 overflow-y-auto flex-1 space-y-3">
                    @forelse ($cart['items'] as $item)
                        <div wire:key="cart-item-{{ $item['unit_id'] }}" class="flex items-center justify-between gap-3 bg-base-200/50 p-3 rounded-xl">
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-sm truncate">{{ $item['product_name'] }}</p>
                                <p class="text-xs text-base-content/60">
                                    {{ $item['unit_name'] }} · Rp {{ number_format($item['price'], 0, ',', '.') }}
                                </p>
                                <p class="text-sm font-bold text-primary mt-1">
                                    Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                </p>
                            </div>

                            {{-- Kontrol Tambah / Kurang Jumlah --}}
                            <div class="flex items-center gap-1.5">
                                <button
                                    type="button"
                                    wire:click="decrement({{ $item['unit_id'] }}, {{ $item['qty'] }})"
                                    class="btn btn-xs btn-square bg-base-100 border-base-300 font-bold"
                                >-</button>

                                <span class="w-7 text-center text-sm font-semibold">{{ $item['qty'] }}</span>

                                <button
                                    type="button"
                                    wire:click="increment({{ $item['unit_id'] }})"
                                    class="btn btn-xs btn-square btn-primary font-bold"
                                >+</button>
                            </div>
                        </div>
                    @empty
                        <div class="py-10 text-center">
                            <p class="text-4xl mb-2">🛒</p>
                            <p class="font-semibold">Keranjang masih kosong</p>
                            <p class="text-xs text-base-content/60 mt-1">Pilih kebutuhan sembako dari katalog dulu yuk.</p>
                        </div>
                    @endforelse
                </div>

                {{-- Ringkasan Total & Tombol Lanjut Bayar --}}
                @if (! empty($cart['items']))
                    <div class="p-5 border-t border-base-200 bg-base-100 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm text-base-content/70">Total Belanja ({{ $cart['total_items'] }} item)</span>
                            <span class="text-lg font-extrabold text-primary">
                                Rp {{ number_format($cart['total_amount'], 0, ',', '.') }}
                            </span>
                        </div>

                        <button
                            type="button"
                            x-on:click="$dispatch('toast', { message: 'Halaman Checkout (Transfer/QRIS/COD) akan kita buat di tahap berikutnya.', type: 'success' })"
                            class="btn btn-primary w-full rounded-xl font-bold"
                        >
                            Lanjut ke Pembayaran
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif
</div>