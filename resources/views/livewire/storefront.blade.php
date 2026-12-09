<div class="space-y-4">
    {{-- Kotak Pencarian Real-time (Debounce 300ms agar hemat query) --}}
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

    {{-- Tab Filter Kategori (Bisa digeser horizontal) --}}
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

    {{-- Daftar Produk (2 Kolom di Mobile) --}}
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
                    $unitsPayload = $product->units->map(fn ($u) => [
                        'id' => $u->id,
                        'name' => $u->unit_name,
                        'price' => (float) $u->price,
                        'conv' => $u->conversion_qty,
                    ])->values();
                @endphp

                <div
                    wire:key="prod-{{ $product->id }}"
                    x-data="{
                        units: {{ Js::from($unitsPayload) }},
                        selectedId: {{ $defaultUnit?->id ?? 0 }},
                        baseStock: {{ $product->stock_qty }},
                        get current() {
                            return this.units.find(u => u.id === this.selectedId) || this.units[0];
                        },
                        get availableUnitStock() {
                            return this.current ? Math.floor(this.baseStock / this.current.conv) : 0;
                        },
                        formatRp(val) {
                            return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
                        }
                    }"
                    class="card bg-base-100 shadow-xs border border-base-200 rounded-2xl overflow-hidden flex flex-col justify-between"
                >
                    <div>
                        {{-- Gambar / Ikon Produk & Badge Stok --}}
                        <div class="relative aspect-4/3 bg-base-200/70 flex items-center justify-center overflow-hidden">
                            @if ($product->image_path)
                                <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="w-full h-full object-cover" loading="lazy">
                            @else
                                <span class="text-4xl">{{ $product->category->icon ?? '📦' }}</span>
                            @endif

                            <span
                                class="badge badge-xs absolute top-2 right-2 font-medium"
                                :class="availableUnitStock > 0 ? 'bg-base-100/90 text-base-content border-base-300' : 'badge-error text-error-content'"
                            >
                                <span x-show="availableUnitStock > 0" x-text="'Stok: ' + availableUnitStock"></span>
                                <span x-show="availableUnitStock <= 0">Habis</span>
                            </span>
                        </div>

                        <div class="p-3 pb-2">
                            <p class="text-[11px] text-base-content/50 font-medium">{{ $product->category->name }}</p>
                            <h3 class="font-semibold text-sm leading-snug line-clamp-2 min-h-[2.5rem] mt-0.5">
                                {{ $product->name }}
                            </h3>

                            {{-- Harga Dinamis Sesuai Satuan Terpilih --}}
                            <p class="text-primary font-bold text-base mt-1.5" x-text="current ? formatRp(current.price) : '-'"></p>

                            {{-- Tombol Pilihan Satuan --}}
                            <div class="flex flex-wrap gap-1 mt-2">
                                <template x-for="unit in units" :key="unit.id">
                                    <button
                                        type="button"
                                        x-on:click="selectedId = unit.id"
                                        x-text="unit.name"
                                        class="px-2 py-0.5 text-[11px] rounded-md border transition cursor-pointer"
                                        :class="selectedId === unit.id
                                            ? 'bg-primary/10 border-primary text-primary font-semibold'
                                            : 'bg-base-100 border-base-300 text-base-content/70 hover:border-base-content/40'"
                                    ></button>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Tombol Tambah ke Keranjang --}}
                    <div class="p-3 pt-1">
                        <button
                            type="button"
                            :disabled="availableUnitStock <= 0"
                            x-on:click="$wire.addToCart(selectedId)"
                            class="btn btn-primary btn-sm w-full rounded-xl font-semibold"
                        >
                            <span x-show="availableUnitStock > 0">+ Keranjang</span>
                            <span x-show="availableUnitStock <= 0">Stok Habis</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>