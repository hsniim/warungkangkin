<div class="space-y-4">
    {{-- Header & Tombol Tambah --}}
    <div class="flex items-center justify-between gap-2">
        <div>
            <h1 class="font-bold text-lg">Produk & Stok</h1>
            <p class="text-xs text-base-content/60">Atur harga eceran/dus dan restok barang warung</p>
        </div>

        <div class="flex gap-1.5">
            <button type="button" wire:click="$set('showCategoryModal', true)" class="btn btn-sm bg-base-100 border-base-300 rounded-xl">
                + Kategori
            </button>
            <button type="button" wire:click="openCreateModal" class="btn btn-sm btn-primary rounded-xl font-bold">
                + Produk
            </button>
        </div>
    </div>

    {{-- Filter & Pencarian --}}
    <div class="space-y-2">
        <div class="flex gap-2">
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama produk..."
                class="input input-bordered input-sm flex-1 bg-base-100 rounded-xl"
            />

            <select wire:model.live="categoryFilter" class="select select-bordered select-sm bg-base-100 rounded-xl max-w-[160px]">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->icon }} {{ $cat->name }}</option>
                @endforeach
            </select>
        </div>

        <button
            type="button"
            wire:click="$toggle('onlyLowStock')"
            class="btn btn-xs rounded-full {{ $onlyLowStock ? 'btn-warning font-bold' : 'bg-base-100 border-base-300' }}"
        >
            ⚠️ Stok Menipis ({{ $lowStockCount }})
        </button>
    </div>

    {{-- Daftar Produk --}}
    <div class="space-y-2.5">
        @forelse ($products as $product)
            @php
                $isLow = $product->stock_qty <= $product->min_stock_alert;
            @endphp

            <div wire:key="adm-prod-{{ $product->id }}" class="bg-base-100 p-3.5 rounded-2xl shadow-xs border {{ $isLow ? 'border-warning/60' : 'border-base-200' }} space-y-2.5">
                <div class="flex items-start gap-3">
                    {{-- Thumbnail --}}
                    <div class="w-14 h-14 rounded-xl bg-base-200 flex items-center justify-center shrink-0 overflow-hidden">
                        @if ($product->image_path)
                            <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                        @else
                            <span class="text-2xl">{{ $product->category->icon ?? '📦' }}</span>
                        @endif
                    </div>

                    <div class="flex-1 min-w-0">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-bold text-sm leading-snug truncate">{{ $product->name }}</h3>
                            <span class="badge badge-xs shrink-0 {{ $product->is_active ? 'badge-success' : 'badge-ghost' }}">
                                {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </div>

                        <p class="text-xs text-base-content/60 mt-0.5">
                            {{ $product->category->name }} · Total Stok Gudang:
                            <strong class="{{ $isLow ? 'text-error' : 'text-base-content' }}">
                                {{ $product->formatted_stock }}
                            </strong>
                            @if ($product->base_unit === 'gram' && $product->stock_qty >= 1000)
                                <span class="text-base-content/50">({{ number_format($product->stock_qty, 0, ',', '.') }} gram)</span>
                            @endif
                        </p>

                        {{-- Daftar Harga & Ketersediaan Stok per Satuan --}}
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            @foreach ($product->units as $unit)
                                @php
                                    $unitAvailable = $unit->conversion_qty > 0
                                        ? (int) floor($product->stock_qty / $unit->conversion_qty)
                                        : 0;
                                @endphp
                                <div class="text-[11px] px-2.5 py-1 rounded-lg bg-base-200/80 border border-base-300/60 flex items-center gap-1.5">
                                    <span>{{ $unit->unit_name }}:</span>
                                    <strong>Rp {{ number_format($unit->price, 0, ',', '.') }}</strong>
                                    <span class="px-1.5 py-0.2 rounded font-semibold {{ $unitAvailable > 0 ? 'bg-success/15 text-success' : 'bg-error/15 text-error' }}">
                                        Stok: {{ $unitAvailable }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- Aksi Cepat --}}
                <div class="flex items-center gap-2 pt-2 border-t border-base-200">
                    <button
                        type="button"
                        wire:click="openRestock({{ $product->id }})"
                        class="btn btn-xs btn-primary rounded-lg font-semibold"
                    >
                        + Restok
                    </button>

                    <button
                        type="button"
                        wire:click="openEditModal({{ $product->id }})"
                        class="btn btn-xs bg-base-100 border-base-300 rounded-lg"
                    >
                        ✏️ Edit Produk & Harga
                    </button>

                    <button
                        type="button"
                        wire:click="toggleActive({{ $product->id }})"
                        class="btn btn-xs btn-ghost ml-auto text-base-content/70"
                    >
                        {{ $product->is_active ? 'Sembunyikan' : 'Tampilkan' }}
                    </button>
                </div>
            </div>
        @empty
            <div class="bg-base-100 rounded-2xl p-8 text-center shadow-xs">
                <p class="text-3xl mb-2">📦</p>
                <p class="font-semibold text-sm">Belum ada produk yang cocok</p>
            </div>
        @endforelse
    </div>

    {{-- Modal Form Tambah / Edit Produk Multi-Satuan --}}
    @if ($showProductModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 p-0 sm:p-4">
            <div class="bg-base-100 w-full max-w-xl rounded-t-3xl sm:rounded-2xl shadow-2xl max-h-[92vh] flex flex-col">
                {{-- Header Modal --}}
                <div class="px-5 py-3.5 border-b border-base-200 flex items-center justify-between shrink-0">
                    <div>
                        <h2 class="font-bold text-base">{{ $editingProductId ? 'Edit Produk & Harga' : 'Tambah Produk Baru' }}</h2>
                        <p class="text-[11px] text-base-content/60">Lengkapi data barang, stok gudang, dan pilihan satuan jual</p>
                    </div>
                    <button type="button" wire:click="$set('showProductModal', false)" class="btn btn-xs btn-circle btn-ghost">✕</button>
                </div>

                {{-- Body Form --}}
                <form wire:submit="saveProduct" class="p-5 overflow-y-auto space-y-4 flex-1">
                    {{-- Bagian 1: Identitas Barang --}}
                    <div class="space-y-3">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-primary">1. Informasi Barang</p>

                        <div>
                            <label class="block text-xs font-semibold mb-1">Nama Produk *</label>
                            <input
                                type="text"
                                wire:model="name"
                                placeholder="Contoh: Indomie Mi Goreng Original 85g / Beras Ramos"
                                class="input input-bordered input-sm w-full rounded-xl"
                            />
                            @error('name') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold mb-1">Kategori *</label>
                                <select wire:model="category_id" class="select select-bordered select-sm w-full rounded-xl">
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->id }}">{{ $cat->icon }} {{ $cat->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold mb-1">Satuan Dasar Gudang (Terkecil) *</label>
                                <input
                                    type="text"
                                    wire:model.live="base_unit"
                                    placeholder="bungkus / gram / pcs / butir"
                                    class="input input-bordered input-sm w-full rounded-xl"
                                />
                                <p class="text-[11px] text-base-content/60 mt-1">
                                    Patokan unit terkecil (misal: <strong>gram</strong> untuk beras/telur curah, <strong>bungkus</strong> untuk mie).
                                </p>
                                @error('base_unit') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold mb-1">Deskripsi Produk (Opsional)</label>
                            <textarea
                                wire:model="description"
                                rows="2"
                                placeholder="Tulis keterangan kualitas barang, ukuran kemasan, atau catatan penyimpanan untuk pembeli..."
                                class="textarea textarea-bordered textarea-sm w-full rounded-xl"
                            ></textarea>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold mb-1">Foto Produk (Opsional, maks 2MB)</label>
                            <div class="flex items-center gap-3">
                                @if ($photo)
                                    <img src="{{ $photo->temporaryUrl() }}" alt="Preview" class="w-12 h-12 rounded-xl object-cover border border-base-300 shrink-0">
                                @elseif ($existingImagePath)
                                    <img src="{{ asset('storage/' . $existingImagePath) }}" alt="Foto Saat Ini" class="w-12 h-12 rounded-xl object-cover border border-base-300 shrink-0">
                                @endif
                                <input type="file" wire:model="photo" accept="image/*" class="file-input file-input-bordered file-input-xs w-full rounded-xl" />
                            </div>
                            @error('photo') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Bagian 2: Stok Gudang --}}
                    <div class="pt-3 border-t border-base-200 space-y-3">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-primary">2. Stok Gudang</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold mb-1">
                                    Total Stok ({{ $base_unit ?: 'satuan dasar' }}) *
                                </label>
                                <input
                                    type="number"
                                    wire:model.live="stock_qty"
                                    min="0"
                                    class="input input-bordered input-sm w-full rounded-xl"
                                />
                                @if (strtolower(trim($base_unit)) === 'gram' && is_numeric($stock_qty) && (int) $stock_qty >= 1000)
                                    <p class="text-[11px] text-success font-semibold mt-1">
                                        Setara dengan: {{ rtrim(rtrim(number_format(((int) $stock_qty) / 1000, 2, ',', '.'), '0'), ',') }} kg
                                    </p>
                                @else
                                    <p class="text-[11px] text-base-content/60 mt-1">
                                        Jumlah fisik dalam satuan <strong>{{ $base_unit ?: 'dasar' }}</strong>.
                                    </p>
                                @endif
                                @error('stock_qty') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-semibold mb-1">Batas Peringatan Menipis *</label>
                                <input
                                    type="number"
                                    wire:model="min_stock_alert"
                                    min="0"
                                    class="input input-bordered input-sm w-full rounded-xl"
                                />
                                <p class="text-[11px] text-base-content/60 mt-1">
                                    Tandai kuning jika stok &le; angka ini.
                                </p>
                                @error('min_stock_alert') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Bagian 3: Variasi Satuan Jual --}}
                    <div class="pt-3 border-t border-base-200 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold uppercase tracking-wider text-primary">3. Variasi Satuan & Harga Jual *</p>
                                <p class="text-[11px] text-base-content/60">Atur pilihan kemasan/berat yang bisa dipilih pembeli</p>
                            </div>
                            <button type="button" wire:click="addUnitRow" class="btn btn-xs btn-outline btn-primary rounded-lg shrink-0">
                                + Tambah Satuan
                            </button>
                        </div>

                        @foreach ($units as $index => $unit)
                            @php
                                $convQty = is_numeric($unit['conversion_qty'] ?? null) ? (int) $unit['conversion_qty'] : 0;
                                $unitPrice = is_numeric($unit['price'] ?? null) ? (float) $unit['price'] : 0;
                                $stockInThisUnit = ($convQty > 0 && is_numeric($stock_qty))
                                    ? (int) floor(((int) $stock_qty) / $convQty)
                                    : 0;
                            @endphp

                            <div wire:key="unit-row-{{ $index }}" class="p-3 rounded-xl bg-base-200/70 border border-base-300 space-y-2.5">
                                <div class="flex items-center justify-between border-b border-base-300/70 pb-1.5">
                                    <label class="flex items-center gap-2 text-xs cursor-pointer">
                                        <input
                                            type="radio"
                                            name="default_unit"
                                            wire:click="setDefaultUnit({{ $index }})"
                                            {{ !empty($unit['is_default']) ? 'checked' : '' }}
                                            class="radio radio-primary radio-xs"
                                        />
                                        <span class="font-bold">Satuan #{{ $index + 1 }} {{ !empty($unit['is_default']) ? '(Harga Utama di Katalog)' : '' }}</span>
                                    </label>

                                    @if (count($units) > 1)
                                        <button type="button" wire:click="removeUnitRow({{ $index }})" class="btn btn-ghost btn-xs text-error h-6 min-h-0 px-2">
                                            Hapus
                                        </button>
                                    @endif
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-base-content/80 mb-1">
                                            Nama Satuan Jual *
                                        </label>
                                        <input
                                            type="text"
                                            wire:model.live="units.{{ $index }}.unit_name"
                                            placeholder="Cth: 1 Dus (40 Bks)"
                                            class="input input-bordered input-xs w-full bg-base-100 rounded-lg h-8"
                                        />
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold text-base-content/80 mb-1">
                                            Isi ({{ $base_unit ?: 'unit' }}) *
                                        </label>
                                        <input
                                            type="number"
                                            wire:model.live="units.{{ $index }}.conversion_qty"
                                            min="1"
                                            placeholder="Cth: 40"
                                            class="input input-bordered input-xs w-full bg-base-100 rounded-lg h-8"
                                        />
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold text-base-content/80 mb-1">
                                            Harga Jual (Rp) *
                                        </label>
                                        <input
                                            type="number"
                                            wire:model.live="units.{{ $index }}.price"
                                            min="100"
                                            placeholder="Cth: 126000"
                                            class="input input-bordered input-xs w-full bg-base-100 rounded-lg h-8"
                                        />
                                    </div>
                                </div>

                                {{-- Ringkasan Konversi Real-Time --}}
                                <div class="text-[11px] text-base-content/70 bg-base-100/80 px-2.5 py-1.5 rounded-lg flex flex-wrap items-center justify-between gap-1">
                                    <span>
                                        Setiap beli <strong>{{ $unit['unit_name'] ?: 'satuan ini' }}</strong> = kurangi <strong>{{ number_format($convQty, 0, ',', '.') }} {{ $base_unit ?: 'unit' }}</strong>
                                    </span>
                                    <span class="font-semibold text-primary">
                                        Rp {{ number_format($unitPrice, 0, ',', '.') }} · Tersedia: {{ $stockInThisUnit }}
                                    </span>
                                </div>

                                @error("units.{$index}.unit_name") <p class="text-error text-[11px]">{{ $message }}</p> @enderror
                                @error("units.{$index}.conversion_qty") <p class="text-error text-[11px]">{{ $message }}</p> @enderror
                                @error("units.{$index}.price") <p class="text-error text-[11px]">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-2 sticky bottom-0 bg-base-100 pb-1">
                        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary btn-sm w-full h-10 rounded-xl font-bold">
                            Simpan Perubahan Produk
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Restok Cepat dengan Indikator Stok per Satuan --}}
    @if ($restockProduct)
        @php
            $selectedRestockUnit = $restockProduct->units->firstWhere('id', $restockUnitId) ?? $restockProduct->units->first();
            $validRestockQty = (is_numeric($restockQty) && (int) $restockQty > 0) ? (int) $restockQty : 0;
            $addedBaseAmount = $selectedRestockUnit ? ($selectedRestockUnit->conversion_qty * $validRestockQty) : 0;
            $projectedBaseStock = $restockProduct->stock_qty + $addedBaseAmount;
        @endphp

        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="bg-base-100 w-full max-w-md rounded-2xl shadow-2xl p-5 space-y-3.5">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-base">Restok Cepat</h3>
                    <button type="button" wire:click="$set('restockProductId', null)" class="btn btn-xs btn-circle btn-ghost">✕</button>
                </div>

                <div>
                    <p class="text-sm font-bold">{{ $restockProduct->name }}</p>
                    <p class="text-xs text-base-content/60 mt-0.5">
                        Total Stok Gudang: <strong>{{ $restockProduct->formatted_stock }}</strong>
                        @if ($restockProduct->base_unit === 'gram')
                            ({{ number_format($restockProduct->stock_qty, 0, ',', '.') }} gram)
                        @endif
                    </p>
                </div>

                {{-- Rincian Sisa Stok per Satuan --}}
                <div class="p-3 rounded-xl bg-base-200/70 border border-base-300/80 space-y-1.5">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-base-content/70">Sisa Stok per Satuan Saat Ini:</p>
                    <div class="grid grid-cols-1 gap-1">
                        @foreach ($restockProduct->units as $u)
                            @php
                                $availUnit = $u->conversion_qty > 0
                                    ? (int) floor($restockProduct->stock_qty / $u->conversion_qty)
                                    : 0;
                            @endphp
                            <div class="flex items-center justify-between text-xs bg-base-100 px-2.5 py-1.5 rounded-lg">
                                <span>{{ $u->unit_name }} <span class="text-base-content/50">({{ number_format($u->conversion_qty, 0, ',', '.') }} {{ $restockProduct->base_unit }})</span></span>
                                <span class="font-bold {{ $availUnit > 0 ? 'text-success' : 'text-error' }}">
                                    {{ $availUnit }} tersedia
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <form wire:submit="submitRestock" class="space-y-3">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Pilih Satuan Barang Masuk</label>
                        <select wire:model.live="restockUnitId" class="select select-bordered select-sm w-full rounded-xl">
                            @foreach ($restockProduct->units as $u)
                                @php
                                    $availOpt = $u->conversion_qty > 0
                                        ? (int) floor($restockProduct->stock_qty / $u->conversion_qty)
                                        : 0;
                                @endphp
                                <option value="{{ $u->id }}">
                                    {{ $u->unit_name }} (Isi: {{ number_format($u->conversion_qty, 0, ',', '.') }} {{ $restockProduct->base_unit }} · Sisa: {{ $availOpt }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Jumlah Masuk ({{ $selectedRestockUnit?->unit_name }})</label>
                        <input type="number" wire:model.live="restockQty" min="1" class="input input-bordered input-sm w-full rounded-xl" />
                        @error('restockQty') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    {{-- Pratinjau Hasil Penambahan Stok --}}
                    @if ($selectedRestockUnit && $validRestockQty > 0)
                        <div class="p-2.5 rounded-xl bg-primary/10 border border-primary/30 text-xs space-y-0.5">
                            <p class="text-base-content/80">
                                Penambahan: <strong>+{{ number_format($addedBaseAmount, 0, ',', '.') }} {{ $restockProduct->base_unit }}</strong>
                            </p>
                            <p class="font-bold text-primary">
                                Stok setelah restok: {{ number_format($projectedBaseStock, 0, ',', '.') }} {{ $restockProduct->base_unit }}
                                @if ($restockProduct->base_unit === 'gram' && $projectedBaseStock >= 1000)
                                    ({{ rtrim(rtrim(number_format($projectedBaseStock / 1000, 2, ',', '.'), '0'), ',') }} kg)
                                @endif
                            </p>
                        </div>
                    @endif

                    <button type="submit" class="btn btn-primary btn-sm w-full h-9 rounded-xl font-bold">
                        Tambahkan ke Stok
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Tambah Kategori Cepat --}}
    @if ($showCategoryModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="bg-base-100 w-full max-w-sm rounded-2xl shadow-2xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-base">Tambah Kategori</h3>
                    <button type="button" wire:click="$set('showCategoryModal', false)" class="btn btn-xs btn-circle btn-ghost">✕</button>
                </div>

                <form wire:submit="saveCategory" class="space-y-3">
                    <div class="grid grid-cols-4 gap-2">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Ikon</label>
                            <input type="text" wire:model="newCategoryIcon" class="input input-bordered input-sm w-full text-center rounded-xl" />
                        </div>
                        <div class="col-span-3">
                            <label class="block text-xs font-semibold mb-1">Nama Kategori</label>
                            <input type="text" wire:model="newCategoryName" placeholder="Misal: Bumbu Dapur" class="input input-bordered input-sm w-full rounded-xl" />
                        </div>
                    </div>
                    @error('newCategoryName') <p class="text-error text-xs">{{ $message }}</p> @enderror

                    <button type="submit" class="btn btn-primary btn-sm w-full rounded-xl font-bold">
                        Simpan Kategori
                    </button>
                </form>
            </div>
        </div>
    @endif
</div>