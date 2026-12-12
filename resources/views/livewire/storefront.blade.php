<div class="space-y-4">
    {{-- Banner Status Operasional Warung (Jika sedang tutup / di luar jam 05:00-21:00) --}}
    @if (! empty($slotInfo['status_banner']))
        <div class="alert alert-warning py-2.5 px-3.5 rounded-2xl text-xs font-medium shadow-xs">
            <span>🕒 {{ $slotInfo['status_banner'] }}</span>
        </div>
    @endif

    {{-- Kotak Pencarian --}}
    <div class="relative">
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari beras, telur, minyak, indomie..."
            class="input input-bordered w-full bg-base-100 pl-10 rounded-xl shadow-xs focus:outline-primary"
        />
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-base-content/40 absolute left-3.5 top-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
    </div>

    {{-- Tab Filter Kategori --}}
    <div class="flex gap-2 overflow-x-auto pb-1 no-scrollbar">
        <button
            type="button"
            wire:click="selectCategory('')"
            class="btn btn-sm rounded-full shrink-0 {{ $category === '' ? 'btn-primary' : 'bg-base-100 border-base-300' }}"
        >
            Semua
        </button>

        @foreach ($categories as $cat)
            <button
                type="button"
                wire:key="cat-{{ $cat->id }}"
                wire:click="selectCategory('{{ $cat->slug }}')"
                class="btn btn-sm rounded-full shrink-0 {{ $category === $cat->slug ? 'btn-primary' : 'bg-base-100 border-base-300' }}"
            >
                <span>{{ $cat->icon }}</span>
                <span>{{ $cat->name }}</span>
            </button>
        @endforeach
    </div>

    {{-- Grid Katalog Produk (Klik Kartu -> Halaman Detail Produk) --}}
    @if ($products->isEmpty())
        <div class="bg-base-100 rounded-2xl p-8 text-center shadow-xs">
            <p class="text-3xl mb-2">🔍</p>
            <p class="font-semibold text-base-content">Barang tidak ditemukan</p>
            <p class="text-sm text-base-content/60 mt-1">Coba kata kunci lain atau pilih kategori "Semua".</p>
        </div>
    @else
        <div class="grid grid-cols-2 gap-3">
            @foreach ($products as $product)
                @php
                    $defaultUnit = $product->units->firstWhere('is_default', true) ?? $product->units->first();
                    $unitSummary = $product->units->pluck('unit_name')->implode(' · ');
                @endphp

                <a
                    href="{{ route('products.show', ['product' => $product->slug]) }}"
                    wire:key="prod-{{ $product->id }}"
                    wire:navigate
                    class="card bg-base-100 shadow-xs border border-base-200 rounded-2xl overflow-hidden flex flex-col justify-between hover:border-primary/60 transition active:scale-[0.99]"
                >
                    <div>
                        {{-- Foto / Ikon Produk --}}
                        <div class="relative aspect-4/3 bg-base-200/70 flex items-center justify-center overflow-hidden">
                            @if ($product->image_path)
                                <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="w-full h-full object-cover" loading="lazy">
                            @else
                                <span class="text-4xl">{{ $product->category->icon ?? '📦' }}</span>
                            @endif

                            @if ($product->stock_qty <= 0)
                                <div class="absolute inset-0 bg-black/45 flex items-center justify-center">
                                    <span class="badge badge-error badge-sm font-bold">Habis</span>
                                </div>
                            @endif
                        </div>

                        <div class="p-3">
                            <p class="text-[11px] text-base-content/50 font-medium truncate">{{ $product->category->name }}</p>
                            <h3 class="font-semibold text-sm leading-snug line-clamp-2 min-h-[2.5rem] mt-0.5">
                                {{ $product->name }}
                            </h3>

                            {{-- Harga Satuan Utama --}}
                            <p class="text-primary font-extrabold text-base mt-1.5">
                                Rp {{ number_format($defaultUnit?->price ?? 0, 0, ',', '.') }}
                            </p>

                            {{-- Indikator Pasif Variasi Satuan --}}
                            <p class="text-[11px] text-base-content/60 truncate mt-1" title="{{ $unitSummary }}">
                                {{ $unitSummary }}
                            </p>
                        </div>
                    </div>

                    {{-- Footer Kartu: Rating & Terjual --}}
                    <div class="px-3 pb-3 pt-1.5 border-t border-base-200/70 flex items-center justify-between text-[11px] text-base-content/60">
                        <span class="flex items-center gap-0.5 font-medium text-base-content/80">
                            <span class="text-warning">⭐</span>
                            {{ $product->reviews_count > 0 ? number_format($product->reviews_avg_rating, 1) : 'Baru' }}
                        </span>
                        <span>Terjual {{ $product->sold_count }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>