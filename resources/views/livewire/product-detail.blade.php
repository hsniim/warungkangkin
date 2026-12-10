<div class="space-y-4 pb-20">
    {{-- Navigasi Atas --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('home') }}" wire:navigate class="btn btn-sm bg-base-100 border-base-300 rounded-xl gap-1">
            ← Kembali ke Katalog
        </a>
        <span class="badge badge-ghost text-xs font-medium">{{ $product->category->name }}</span>
    </div>

    {{-- Kartu Utama Produk --}}
    <div class="bg-base-100 rounded-2xl shadow-xs border border-base-200 overflow-hidden">
        {{-- Foto Produk --}}
        <div class="relative aspect-4/3 bg-base-200/70 flex items-center justify-center overflow-hidden">
            @if ($product->image_path)
                <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
            @else
                <span class="text-6xl">{{ $product->category->icon ?? '📦' }}</span>
            @endif

            @if ($product->stock_qty <= 0)
                <div class="absolute inset-0 bg-black/50 flex items-center justify-center">
                    <span class="badge badge-error badge-lg font-bold">Stok Habis</span>
                </div>
            @endif
        </div>

        <div class="p-4 space-y-3">
            {{-- Harga & Nama Produk --}}
            <div>
                <p class="text-2xl font-extrabold text-primary">
                    Rp {{ number_format($selectedUnit?->price ?? 0, 0, ',', '.') }}
                </p>
                <h1 class="font-bold text-lg leading-snug mt-1">{{ $product->name }}</h1>
            </div>

            {{-- Indikator Rating, Ulasan, Terjual, & Sisa Stok --}}
            <div class="flex items-center flex-wrap gap-3 text-xs text-base-content/70 pt-1 border-t border-base-200">
                <span class="flex items-center gap-1 font-semibold text-base-content">
                    <span class="text-warning">⭐</span>
                    {{ $product->reviews_count > 0 ? number_format($product->reviews_avg_rating, 1) : 'Baru' }}
                    <span class="font-normal text-base-content/60">({{ $product->reviews_count }} ulasan)</span>
                </span>
                <span>•</span>
                <span>Terjual <strong>{{ $product->sold_count }}</strong></span>
                <span>•</span>
                <span>
                    Stok satuan ini:
                    <strong class="{{ $availableStock > 0 ? 'text-success' : 'text-error' }}">
                        {{ $availableStock }}
                    </strong>
                </span>
            </div>

            {{-- Pilihan Satuan Beli --}}
            <div class="pt-2 border-t border-base-200 space-y-2">
                <p class="text-xs font-bold text-base-content/80">Pilih Satuan:</p>
                <div class="flex flex-wrap gap-2">
                    @foreach ($product->units as $unit)
                        @php
                            $unitStock = (int) floor($product->stock_qty / $unit->conversion_qty);
                        @endphp
                        <button
                            type="button"
                            wire:key="detail-unit-{{ $unit->id }}"
                            wire:click="selectUnit({{ $unit->id }})"
                            class="px-3 py-1.5 text-xs rounded-xl border transition cursor-pointer {{ $selectedUnitId === $unit->id
                                ? 'bg-primary/10 border-primary text-primary font-bold'
                                : 'bg-base-100 border-base-300 text-base-content/80 hover:border-base-content/40' }}"
                        >
                            <span>{{ $unit->unit_name }}</span>
                            @if ($unitStock <= 0)
                                <span class="text-[10px] text-error ml-1">(Habis)</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            {{-- Jumlah Beli --}}
            <div class="pt-2 border-t border-base-200 flex items-center justify-between">
                <span class="text-xs font-bold text-base-content/80">Jumlah:</span>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        wire:click="decrementQty"
                        @disabled($qty <= 1 || $availableStock <= 0)
                        class="btn btn-sm btn-square bg-base-100 border-base-300 font-bold"
                    >-</button>

                    <span class="w-10 text-center font-bold text-sm">{{ $availableStock > 0 ? $qty : 0 }}</span>

                    <button
                        type="button"
                        wire:click="incrementQty"
                        @disabled($qty >= $availableStock || $availableStock <= 0)
                        class="btn btn-sm btn-square bg-base-100 border-base-300 font-bold"
                    >+</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Deskripsi Produk --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-1.5">
        <h2 class="font-bold text-sm">Deskripsi Produk</h2>
        <p class="text-xs text-base-content/80 leading-relaxed whitespace-pre-line">
            {{ $product->description ?: 'Produk kebutuhan harian pilihan Warung Kangkin dalam kondisi segar dan siap diambil di warung.' }}
        </p>
        <p class="text-[11px] text-base-content/50 pt-1">
            Total stok gudang warung: {{ $product->formatted_stock }}
        </p>
    </div>

    {{-- Ulasan Pembeli --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="font-bold text-sm">Ulasan Pembeli ({{ $product->reviews_count }})</h2>
            @if ($product->reviews_count > 0)
                <span class="text-xs font-bold text-warning">⭐ {{ number_format($product->reviews_avg_rating, 1) }} / 5.0</span>
            @endif
        </div>

        @forelse ($product->reviews as $review)
            <div wire:key="rev-{{ $review->id }}" class="pt-2.5 border-t border-base-200 space-y-1">
                <div class="flex items-center justify-between">
                    <span class="font-semibold text-xs">{{ $review->customer_name }}</span>
                    <span class="text-xs text-warning font-bold">
                        {{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}
                    </span>
                </div>
                @if ($review->comment)
                    <p class="text-xs text-base-content/80">{{ $review->comment }}</p>
                @endif
                <p class="text-[10px] text-base-content/50">{{ $review->created_at->diffForHumans() }}</p>
            </div>
        @empty
            <p class="text-xs text-base-content/60 py-2">Belum ada ulasan untuk produk ini.</p>
        @endforelse
    </div>

    {{-- Bilah Aksi Bawah (Gaya Shopee / Tokopedia: Kiri + Keranjang, Kanan Beli Langsung) --}}
    <div class="fixed bottom-0 inset-x-0 z-40 bg-base-100 border-t border-base-300 shadow-[0_-2px_10px_rgba(0,0,0,0.06)]">
        <div class="max-w-2xl mx-auto px-4 h-16 flex items-center gap-2.5">
            <button
                type="button"
                wire:click="addToCart"
                @disabled($availableStock <= 0)
                class="btn btn-outline btn-primary flex-1 rounded-xl font-bold text-sm"
            >
                + Keranjang
            </button>

            <button
                type="button"
                wire:click="buyNow"
                @disabled($availableStock <= 0)
                class="btn btn-primary flex-1 rounded-xl font-bold text-sm"
            >
                {{ $availableStock > 0 ? 'Beli Langsung' : 'Stok Habis' }}
            </button>
        </div>
    </div>
</div>