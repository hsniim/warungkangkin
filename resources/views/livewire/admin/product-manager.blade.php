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
                                {{ $product->is_active ? 'Aktif' : 'Disembunyikan' }}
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
                <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-base-200">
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
                        ✏️ Edit
                    </button>

                    <button
                        type="button"
                        wire:click="openStockHistory({{ $product->id }})"
                        class="btn btn-xs bg-base-100 border-base-300 rounded-lg"
                    >
                        📜 Riwayat Stok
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

    {{-- Modal Form Tambah / Edit Produk Terpandu (Dengan Backdrop Lock) --}}
    @if ($showProductModal)
        @php
            // Cari harga per unit dasar terendah untuk deteksi salah ketik harga grosir
            $smallestUnitPricePerBase = null;
            foreach ($units as $uCheck) {
                $c = is_numeric($uCheck['conversion_qty'] ?? null) ? (int) $uCheck['conversion_qty'] : 0;
                $p = is_numeric($uCheck['price'] ?? null) ? (float) $uCheck['price'] : 0;
                if ($c === 1 && $p > 0) {
                    $smallestUnitPricePerBase = $p;
                    break;
                }
            }
        @endphp

        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/65 p-0 sm:p-4">
            <div class="bg-base-100 w-full max-w-xl rounded-t-3xl sm:rounded-2xl shadow-2xl max-h-[92vh] flex flex-col">
                {{-- Header Modal --}}
                <div class="px-5 py-3.5 border-b border-base-200 flex items-center justify-between shrink-0">
                    <div>
                        <h2 class="font-bold text-base">{{ $editingProductId ? 'Edit Produk & Harga' : 'Tambah Produk Baru' }}</h2>
                        <p class="text-[11px] text-base-content/60">Ikuti urutan langkah 1 sampai 3 di bawah ini</p>
                    </div>
                    <button type="button" wire:click="$set('showProductModal', false)" class="btn btn-xs btn-circle btn-ghost">✕</button>
                </div>

                {{-- Body Form --}}
                <form wire:submit="saveProduct" class="p-5 overflow-y-auto space-y-4 flex-1">
                    {{-- Bagian 1: Identitas Barang --}}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-primary">1. Informasi Barang</p>
                            <label class="flex items-center gap-2 text-xs cursor-pointer">
                                <span class="font-medium">Tampil di Katalog</span>
                                <input type="checkbox" wire:model="is_active" class="toggle toggle-primary toggle-xs" />
                            </label>
                        </div>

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

                        <div>
                            <label class="block text-xs font-semibold mb-1">Kategori *</label>
                            <select wire:model="category_id" class="select select-bordered select-sm w-full rounded-xl">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->icon }} {{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Pilihan Tipe Barang (Hanya saat Tambah Baru, terkunci saat Edit) --}}
                        @if (! $editingProductId)
                            <div class="space-y-2">
                                <label class="block text-xs font-semibold">Cara Hitung Stok Barang Ini *</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        wire:click="setProductType('unit')"
                                        class="p-2.5 rounded-xl border text-left transition cursor-pointer {{ $productType === 'unit' ? 'border-primary bg-primary/10' : 'border-base-300 bg-base-100' }}"
                                    >
                                        <p class="font-bold text-xs">📦 Satuan / Kemasan</p>
                                        <p class="text-[11px] text-base-content/60 mt-0.5">Pcs, bungkus, renceng, dus, botol</p>
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="setProductType('weight')"
                                        class="p-2.5 rounded-xl border text-left transition cursor-pointer {{ $productType === 'weight' ? 'border-primary bg-primary/10' : 'border-base-300 bg-base-100' }}"
                                    >
                                        <p class="font-bold text-xs">⚖️ Timbangan (Gram / Kg)</p>
                                        <p class="text-[11px] text-base-content/60 mt-0.5">Beras, telur curah, gula kiloan</p>
                                    </button>
                                </div>

                                @if ($productType === 'unit')
                                    <div class="pt-1 space-y-1.5">
                                        <label class="block text-xs font-semibold">Satuan Terkecil Barang Ini *</label>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach (['pcs', 'bungkus', 'sachet', 'botol', 'pouch', 'butir'] as $preset)
                                                <button
                                                    type="button"
                                                    wire:click="$set('base_unit', '{{ $preset }}')"
                                                    class="btn btn-xs rounded-lg {{ strtolower($base_unit) === $preset ? 'btn-neutral' : 'bg-base-200 border-0' }}"
                                                >
                                                    {{ $preset }}
                                                </button>
                                            @endforeach
                                        </div>
                                        <input
                                            type="text"
                                            wire:model.live="base_unit"
                                            placeholder="Atau ketik satuan terkecil lainnya..."
                                            class="input input-bordered input-xs w-full rounded-lg mt-1"
                                        />
                                    </div>
                                @else
                                    <div class="p-2.5 rounded-xl bg-info/10 border border-info/30 text-[11px] text-base-content/80">
                                        Satuan dasar otomatis dikunci ke <strong>gram</strong> agar Anda bisa menjual pecahan 250g (1/4 kg), 500g (1/2 kg), hingga karungan.
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="p-2.5 rounded-xl bg-base-200/70 border border-base-300 flex items-center justify-between text-xs">
                                <span class="text-base-content/70">Satuan Dasar Gudang (Terkunci):</span>
                                <span class="badge badge-neutral badge-sm font-bold uppercase">{{ $base_unit }}</span>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold mb-1">Deskripsi Produk (Opsional)</label>
                            <textarea
                                wire:model="description"
                                rows="2"
                                placeholder="Tulis keterangan kualitas barang, ukuran kemasan, atau catatan untuk pembeli..."
                                class="textarea textarea-bordered textarea-sm w-full rounded-xl"
                            ></textarea>
                        </div>

                        {{-- Foto Produk dengan Kompresi Otomatis --}}
                        <div
                            x-data="{
                                compressing: false,
                                async handleProductPhoto(event) {
                                    const rawFile = event.target.files[0];
                                    if (!rawFile) return;
                                    this.compressing = true;
                                    const compressed = await window.warungCompressImage(rawFile, 1024, 0.8);
                                    $wire.upload('photo', compressed, () => {
                                        this.compressing = false;
                                    }, () => {
                                        this.compressing = false;
                                    });
                                }
                            }"
                        >
                            <label class="block text-xs font-semibold mb-1">Foto Produk (Otomatis dikompres)</label>
                            <div class="flex items-center gap-3">
                                @if ($photo)
                                    <img src="{{ $photo->temporaryUrl() }}" alt="Preview" class="w-12 h-12 rounded-xl object-cover border border-base-300 shrink-0">
                                @elseif ($existingImagePath && ! $removeExistingPhoto)
                                    <div class="relative shrink-0">
                                        <img src="{{ asset('storage/' . $existingImagePath) }}" alt="Foto Saat Ini" class="w-12 h-12 rounded-xl object-cover border border-base-300">
                                        <button
                                            type="button"
                                            wire:click="markRemoveExistingPhoto"
                                            title="Hapus foto produk"
                                            class="badge badge-error badge-xs absolute -top-1.5 -right-1.5 cursor-pointer"
                                        >✕</button>
                                    </div>
                                @endif
                                <input type="file" x-on:change="handleProductPhoto($event)" accept="image/*" class="file-input file-input-bordered file-input-xs w-full rounded-xl" />
                            </div>
                            <p x-show="compressing" style="display: none;" class="text-[11px] text-info mt-1">Mengoptimalkan ukuran foto...</p>
                            @error('photo') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    {{-- Bagian 2: Variasi Satuan & Harga Jual --}}
                    <div class="pt-3 border-t border-base-200 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-extrabold uppercase tracking-wider text-primary">2. Variasi Satuan & Harga Jual *</p>
                                <p class="text-[11px] text-base-content/60">Atur pilihan kemasan/ukuran yang tampil di pembeli</p>
                            </div>
                            <button type="button" wire:click="addUnitRow" class="btn btn-xs btn-outline btn-primary rounded-lg shrink-0">
                                + Tambah Satuan
                            </button>
                        </div>

                        {{-- Tombol Cepat Ukuran Timbangan (Jika tipe weight) --}}
                        @if ($productType === 'weight' || $base_unit === 'gram')
                            <div class="flex flex-wrap items-center gap-1.5 bg-base-200/60 p-2 rounded-xl">
                                <span class="text-[11px] font-semibold text-base-content/70 mr-1">Tambah Cepat:</span>
                                <button type="button" wire:click="addQuickWeightUnit('250 Gram (1/4 Kg)', 250)" class="btn btn-xs bg-base-100 border-base-300 rounded-lg">+ 1/4 Kg</button>
                                <button type="button" wire:click="addQuickWeightUnit('500 Gram (1/2 Kg)', 500)" class="btn btn-xs bg-base-100 border-base-300 rounded-lg">+ 1/2 Kg</button>
                                <button type="button" wire:click="addQuickWeightUnit('1 Kg', 1000)" class="btn btn-xs bg-base-100 border-base-300 rounded-lg">+ 1 Kg</button>
                                <button type="button" wire:click="addQuickWeightUnit('5 Kg', 5000)" class="btn btn-xs bg-base-100 border-base-300 rounded-lg">+ 5 Kg</button>
                                <button type="button" wire:click="addQuickWeightUnit('1 Karung (25 Kg)', 25000)" class="btn btn-xs bg-base-100 border-base-300 rounded-lg">+ 25 Kg</button>
                            </div>
                        @endif

                        @foreach ($units as $index => $unit)
                            @php
                                $convQty = is_numeric($unit['conversion_qty'] ?? null) ? (int) $unit['conversion_qty'] : 0;
                                $unitPrice = is_numeric($unit['price'] ?? null) ? (float) $unit['price'] : 0;
                                $pricePerBase = ($convQty > 0 && $unitPrice > 0) ? ($unitPrice / $convQty) : 0;

                                // Deteksi anomali: harga grosir per unit dasar lebih mahal dari satuan eceran (1 unit)
                                $isPriceAnomaly = $smallestUnitPricePerBase !== null
                                    && $convQty > 1
                                    && $pricePerBase > $smallestUnitPricePerBase;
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
                                        <button
                                            type="button"
                                            wire:click="removeUnitRow({{ $index }})"
                                            @if (!empty($unit['has_orders']))
                                                wire:confirm="Satuan ini pernah dipakai di nota pesanan lama. Yakin ingin menghapusnya?"
                                            @endif
                                            class="btn btn-ghost btn-xs text-error h-6 min-h-0 px-2"
                                        >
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

                                {{-- Asisten Kalkulasi Harga & Konversi --}}
                                <div class="text-[11px] text-base-content/70 bg-base-100/80 px-2.5 py-1.5 rounded-lg flex flex-wrap items-center justify-between gap-1">
                                    <span>
                                        1x beli = potong <strong>{{ number_format($convQty, 0, ',', '.') }} {{ $base_unit ?: 'unit' }}</strong>
                                    </span>
                                    @if ($pricePerBase > 0 && $convQty > 1)
                                        <span class="font-medium text-base-content/80">
                                            Hitungan: Rp {{ number_format($pricePerBase, 0, ',', '.') }} / {{ $base_unit }}
                                        </span>
                                    @endif
                                </div>

                                @if ($isPriceAnomaly)
                                    <p class="text-[11px] text-warning font-semibold">
                                        ⚠️ Periksa kembali: Harga satuan besar ini (Rp {{ number_format($pricePerBase, 0, ',', '.') }}/{{ $base_unit }}) lebih mahal daripada harga eceran (Rp {{ number_format($smallestUnitPricePerBase, 0, ',', '.') }}/{{ $base_unit }}).
                                    </p>
                                @endif

                                @error("units.{$index}.unit_name") <p class="text-error text-[11px]">{{ $message }}</p> @enderror
                                @error("units.{$index}.conversion_qty") <p class="text-error text-[11px]">{{ $message }}</p> @enderror
                                @error("units.{$index}.price") <p class="text-error text-[11px]">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>

                    {{-- Bagian 3: Stok Gudang (Berbeda antara Tambah Baru vs Edit Produk) --}}
                    <div class="pt-3 border-t border-base-200 space-y-3">
                        <p class="text-xs font-extrabold uppercase tracking-wider text-primary">3. Pengaturan Stok Gudang</p>

                        @if (! $editingProductId)
                            {{-- Mode Tambah Produk Baru: Hitung Stok Awal Otomatis --}}
                            <div class="p-3 rounded-xl bg-base-200/60 border border-base-300 space-y-2.5">
                                <p class="text-xs font-semibold">Input Stok Awal (Otomatis Dikonversi)</p>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-[11px] font-semibold mb-1">Satuan Input Stok</label>
                                        <select wire:model.live="initialStockUnitIndex" class="select select-bordered select-xs w-full bg-base-100 rounded-lg h-8">
                                            <option value="base">Satuan Dasar ({{ $base_unit ?: 'unit' }})</option>
                                            @foreach ($units as $idx => $uOpt)
                                                @if (!empty($uOpt['unit_name']))
                                                    <option value="{{ $idx }}">
                                                        {{ $uOpt['unit_name'] }} ({{ number_format((int)($uOpt['conversion_qty'] ?? 1), 0, ',', '.') }} {{ $base_unit }})
                                                    </option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-semibold mb-1">Jumlah Stok Awal</label>
                                        <input
                                            type="number"
                                            wire:model.live="initialStockMultiplier"
                                            min="0"
                                            class="input input-bordered input-xs w-full bg-base-100 rounded-lg h-8"
                                        />
                                    </div>
                                </div>

                                @php $computedInit = $this->getComputedInitialStock(); @endphp
                                <div class="text-xs bg-primary/10 text-primary font-bold px-3 py-2 rounded-lg">
                                    Total stok gudang tercatat: {{ number_format($computedInit, 0, ',', '.') }} {{ $base_unit }}
                                    @if (strtolower($base_unit) === 'gram' && $computedInit >= 1000)
                                        ({{ rtrim(rtrim(number_format($computedInit / 1000, 2, ',', '.'), '0'), ',') }} kg)
                                    @endif
                                </div>
                                @error('initialStockMultiplier') <p class="text-error text-xs">{{ $message }}</p> @enderror
                            </div>
                        @else
                            {{-- Mode Edit Produk: Stok Terkunci + Opsi Koreksi Opname --}}
                            <div class="p-3 rounded-xl bg-base-200/60 border border-base-300 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div>
                                        <p class="text-[11px] text-base-content/60">Stok Gudang Tercatat Saat Ini:</p>
                                        <p class="font-extrabold text-sm">
                                            {{ number_format((int) $stock_qty, 0, ',', '.') }} {{ $base_unit }}
                                            @if (strtolower($base_unit) === 'gram' && (int) $stock_qty >= 1000)
                                                ({{ rtrim(rtrim(number_format(((int) $stock_qty) / 1000, 2, ',', '.'), '0'), ',') }} kg)
                                            @endif
                                        </p>
                                    </div>

                                    <label class="flex items-center gap-1.5 text-xs cursor-pointer">
                                        <input type="checkbox" wire:model.live="enableStockCorrection" class="checkbox checkbox-warning checkbox-xs" />
                                        <span class="font-semibold text-warning-content">Koreksi Opname</span>
                                    </label>
                                </div>

                                @if (! $enableStockCorrection)
                                    <p class="text-[11px] text-base-content/60">
                                        Untuk menambah stok barang kulakan, gunakan tombol <strong>+ Restok</strong> di halaman daftar produk agar tercatat rapi di riwayat.
                                    </p>
                                @else
                                    <div class="pt-2 border-t border-base-300 space-y-2">
                                        <div>
                                            <label class="block text-[11px] font-semibold mb-1">
                                                Stok Fisik Sebenarnya ({{ $base_unit }}) *
                                            </label>
                                            <input
                                                type="number"
                                                wire:model="correctedStockQty"
                                                min="0"
                                                class="input input-bordered input-xs w-full bg-base-100 rounded-lg h-8"
                                            />
                                            @error('correctedStockQty') <p class="text-error text-[11px]">{{ $message }}</p> @enderror
                                        </div>

                                        <div>
                                            <label class="block text-[11px] font-semibold mb-1">Alasan Koreksi Stok *</label>
                                            <input
                                                type="text"
                                                wire:model="correctionReason"
                                                placeholder="Contoh: Selisih hitung rak / 2 bungkus rusak"
                                                class="input input-bordered input-xs w-full bg-base-100 rounded-lg h-8"
                                            />
                                            @error('correctionReason') <p class="text-error text-[11px]">{{ $message }}</p> @enderror
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold mb-1">Batas Peringatan Stok Menipis ({{ $base_unit }}) *</label>
                            <input
                                type="number"
                                wire:model="min_stock_alert"
                                min="0"
                                class="input input-bordered input-sm w-full rounded-xl"
                            />
                            <p class="text-[11px] text-base-content/60 mt-1">
                                Produk akan ditandai kuning jika sisa stok &le; angka ini.
                            </p>
                            @error('min_stock_alert') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="pt-2 sticky bottom-0 bg-base-100 pb-1 flex gap-2">
                        <button type="button" wire:click="$set('showProductModal', false)" class="btn btn-ghost btn-sm rounded-xl">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary btn-sm flex-1 h-10 rounded-xl font-bold">
                            Simpan Produk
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

    {{-- Modal Riwayat Mutasi Stok --}}
    @if ($historyProduct)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="bg-base-100 w-full max-w-md rounded-2xl shadow-2xl max-h-[85vh] flex flex-col">
                <div class="px-5 py-3.5 border-b border-base-200 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-sm">Riwayat Mutasi Stok</h3>
                        <p class="text-xs text-base-content/60 truncate">{{ $historyProduct->name }}</p>
                    </div>
                    <button type="button" wire:click="$set('historyProductId', null)" class="btn btn-xs btn-circle btn-ghost">✕</button>
                </div>

                <div class="p-4 overflow-y-auto space-y-2 flex-1">
                    @forelse ($historyProduct->stockLogs as $log)
                        <div class="p-2.5 rounded-xl bg-base-200/60 border border-base-300/60 flex items-center justify-between gap-2 text-xs">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold">{{ $log->type_label }}</span>
                                    @if ($log->reference)
                                        <span class="badge badge-xs badge-ghost font-mono">{{ $log->reference }}</span>
                                    @endif
                                </div>
                                @if ($log->notes)
                                    <p class="text-[11px] text-base-content/70 truncate mt-0.5">{{ $log->notes }}</p>
                                @endif
                                <p class="text-[10px] text-base-content/50 mt-0.5">{{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                            </div>

                            <div class="text-right shrink-0">
                                <p class="font-extrabold {{ $log->qty_change >= 0 ? 'text-success' : 'text-error' }}">
                                    {{ $log->qty_change >= 0 ? '+' : '' }}{{ number_format($log->qty_change, 0, ',', '.') }} {{ $historyProduct->base_unit }}
                                </p>
                                <p class="text-[10px] text-base-content/60">
                                    Sisa: {{ number_format($log->stock_after, 0, ',', '.') }}
                                </p>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-base-content/60 text-center py-6">Belum ada catatan mutasi stok untuk produk ini.</p>
                    @endforelse
                </div>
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