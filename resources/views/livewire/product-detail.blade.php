<div
    x-data="{
        justAdded: false,
        timer: null,
        triggerFeedback() {
            this.justAdded = true;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => { this.justAdded = false }, 2200);
        }
    }"
    x-on:item-added-feedback.window="triggerFeedback()"
    class="space-y-4 pb-8"
>
    {{-- Header Kembali --}}
    <div class="flex items-center gap-2">
        <a href="{{ route('home') }}" wire:navigate class="btn btn-sm btn-circle bg-base-100 border-base-300">
            ←
        </a>
        <div class="min-w-0">
            <p class="text-xs text-base-content/60">{{ $product->category->icon ?? '📦' }} {{ $product->category->name }}</p>
            <h1 class="font-bold text-base truncate">{{ $product->name }}</h1>
        </div>
    </div>

    {{-- Foto Produk --}}
    <div class="bg-base-100 rounded-3xl overflow-hidden border border-base-200 shadow-xs">
        <div class="aspect-square max-h-72 w-full bg-base-200/70 flex items-center justify-center">
            @if ($product->image_path)
                <img
                    src="/storage/{{ ltrim($product->image_path, '/') }}"
                    alt="{{ $product->name }}"
                    class="w-full h-full object-contain"
                >
            @else
                <span class="text-6xl">{{ $product->category->icon ?? '📦' }}</span>
            @endif
        </div>

        <div class="p-4 space-y-2">
            <div class="flex items-start justify-between gap-2">
                <h2 class="font-extrabold text-lg leading-snug">{{ $product->name }}</h2>
                <span class="badge badge-sm shrink-0 {{ $product->stock_qty > 0 ? 'badge-success badge-outline font-semibold' : 'badge-error' }}">
                    {{ $product->stock_qty > 0 ? 'Stok: ' . $product->formatted_stock : 'Habis' }}
                </span>
            </div>

            @if ($selectedUnit)
                <p class="text-2xl font-extrabold text-primary">
                    Rp {{ number_format($selectedUnit->price, 0, ',', '.') }}
                    <span class="text-xs font-normal text-base-content/60">/ {{ $selectedUnit->unit_name }}</span>
                </p>
            @endif

            @if ($product->description)
                <p class="text-xs text-base-content/75 leading-relaxed pt-1 border-t border-base-200">
                    {{ $product->description }}
                </p>
            @endif
        </div>
    </div>

    {{-- Pilih Satuan & Jumlah --}}
    <div class="bg-base-100 p-4 rounded-2xl border border-base-200 shadow-xs space-y-3.5">
        <div>
            <label class="block text-xs font-bold mb-2">1. Pilih Ukuran / Satuan</label>
            <div class="flex flex-wrap gap-2">
                @foreach ($product->units as $unit)
                    @php
                        $unitAvail = $unit->conversion_qty > 0
                            ? (int) floor($product->stock_qty / $unit->conversion_qty)
                            : 0;
                    @endphp
                    <button
                        type="button"
                        wire:click="selectUnit({{ $unit->id }})"
                        @disabled($unitAvail <= 0)
                        class="px-3 py-2 rounded-xl border text-left transition cursor-pointer {{ $selectedUnitId === $unit->id ? 'border-primary bg-primary/10 ring-1 ring-primary' : 'border-base-300 bg-base-100' }} {{ $unitAvail <= 0 ? 'opacity-40 cursor-not-allowed' : '' }}"
                    >
                        <p class="text-xs font-bold">{{ $unit->unit_name }}</p>
                        <p class="text-[11px] text-primary font-semibold">Rp {{ number_format($unit->price, 0, ',', '.') }}</p>
                    </button>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between pt-2 border-t border-base-200">
            <div>
                <p class="text-xs font-bold">2. Jumlah Beli</p>
                <p class="text-[11px] text-base-content/60">Tersedia: {{ $maxAvailable }} {{ $selectedUnit?->unit_name }}</p>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    wire:click="decrementQty"
                    @disabled($qty <= 1 || $maxAvailable <= 0)
                    class="btn btn-sm btn-circle bg-base-200 border-0 font-bold"
                >−</button>

                <span class="w-8 text-center font-extrabold text-base">{{ $qty }}</span>

                <button
                    type="button"
                    wire:click="incrementQty"
                    @disabled($qty >= $maxAvailable || $maxAvailable <= 0)
                    class="btn btn-sm btn-circle bg-base-200 border-0 font-bold"
                >+</button>
            </div>
        </div>

        {{-- Indikator Status Barang di Keranjang --}}
        @if ($inCartQtyForSelected > 0)
            <div class="px-3 py-2 rounded-xl bg-success/10 border border-success/30 flex items-center justify-between text-xs">
                <span class="text-success font-semibold">
                    🛒 Sudah ada <strong>{{ $inCartQtyForSelected }} {{ $selectedUnit?->unit_name }}</strong> di keranjang Anda
                </span>
                <button type="button" x-on:click="$dispatch('open-cart')" class="link link-success font-bold">
                    Buka Keranjang
                </button>
            </div>
        @endif

        {{-- Tombol Aksi dengan Indikator Visual Jelas --}}
        @if ($maxAvailable > 0)
            <div class="grid grid-cols-2 gap-2 pt-1">
                <button
                    type="button"
                    wire:click="addToCart"
                    wire:loading.attr="disabled"
                    wire:target="addToCart"
                    wire:offline.attr="disabled"
                    :class="justAdded ? 'btn-success text-success-content' : 'btn-outline btn-primary'"
                    class="btn btn-sm h-11 rounded-xl font-bold transition-all"
                >
                    <span wire:loading.remove wire:target="addToCart" x-show="!justAdded">
                        + Keranjang
                    </span>
                    <span wire:loading.remove wire:target="addToCart" x-show="justAdded" style="display: none;">
                        ✓ Masuk Keranjang!
                    </span>
                    <span wire:loading wire:target="addToCart" class="flex items-center gap-1.5">
                        <span class="loading loading-spinner loading-xs"></span> Menambah...
                    </span>
                </button>

                <button
                    type="button"
                    wire:click="buyNow"
                    wire:loading.attr="disabled"
                    wire:target="buyNow"
                    wire:offline.attr="disabled"
                    class="btn btn-primary btn-sm h-11 rounded-xl font-bold"
                >
                    <span wire:loading.remove wire:target="buyNow">⚡ Beli Langsung</span>
                    <span wire:loading wire:target="buyNow">Memproses...</span>
                </button>
            </div>
        @else
            <button type="button" disabled class="btn btn-disabled btn-sm w-full h-10 rounded-xl font-bold">
                Stok Satuan Ini Sedang Habis
            </button>
        @endif
    </div>
</div>