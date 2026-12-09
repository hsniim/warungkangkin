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

            <select wire:model.live="categoryFilter" class="select select-bordered select-sm bg-base-100 rounded-xl max-w-[140px]">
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
                            {{ $product->category->name }} · Sisa Stok:
                            <strong class="{{ $isLow ? 'text-error' : 'text-base-content' }}">
                                {{ $product->formatted_stock }}
                            </strong>
                        </p>

                        {{-- Daftar Harga Satuan --}}
                        <div class="flex flex-wrap gap-1 mt-1.5">
                            @foreach ($product->units as $unit)
                                <span class="text-[11px] px-2 py-0.5 rounded-md bg-base-200/80 text-base-content/80">
                                    {{ $unit->unit_name }}: <strong>Rp {{ number_format($unit->price, 0, ',', '.') }}</strong>
                                </span>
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
                        ✏️ Edit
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
            <div class="bg-base-100 w-full max-w-lg rounded-t-3xl sm:rounded-2xl shadow-2xl max-h-[90vh] flex flex-col">
                <div class="px-5 py-3.5 border-b border-base-200 flex items-center justify-between">
                    <h2 class="font-bold text-base">{{ $editingProductId ? 'Edit Produk' : 'Tambah Produk Baru' }}</h2>
                    <button type="button" wire:click="$set('showProductModal', false)" class="btn btn-xs btn-circle btn-ghost">✕</button>
                </div>

                <form wire:submit="saveProduct" class="p-5 overflow-y-auto space-y-3.5 flex-1">
                    <div>
                        <label class="label py-0.5 text-xs font-semibold">Nama Produk *</label>
                        <input type="text" wire:model="name" placeholder="Contoh: Gula Pasir Gulaku 1 Kg" class="input input-bordered input-sm w-full rounded-xl" />
                        @error('name') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="label py-0.5 text-xs font-semibold">Kategori *</label>
                            <select wire:model="category_id" class="select select-bordered select-sm w-full rounded-xl">
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}">{{ $cat->icon }} {{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="label py-0.5 text-xs font-semibold">Satuan Dasar Stok *</label>
                            <input type="text" wire:model="base_unit" placeholder="bungkus / gram / pcs" class="input input-bordered input-sm w-full rounded-xl" />
                            @error('base_unit') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div>
                            <label class="label py-0.5 text-xs font-semibold">Total Stok ({{ $base_unit ?: 'satuan dasar' }}) *</label>
                            <input type="number" wire:model="stock_qty" min="0" class="input input-bordered input-sm w-full rounded-xl" />
                        </div>

                        <div>
                            <label class="label py-0.5 text-xs font-semibold">Batas Alert Menipis *</label>
                            <input type="number" wire:model="min_stock_alert" min="0" class="input input-bordered input-sm w-full rounded-xl" />
                        </div>
                    </div>

                    {{-- Foto Produk --}}
                    <div>
                        <label class="label py-0.5 text-xs font-semibold">Foto Produk (Opsional, maks 2MB)</label>
                        <input type="file" wire:model="photo" accept="image/*" class="file-input file-input-bordered file-input-xs w-full rounded-xl" />
                        @error('photo') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    {{-- Variasi Satuan Jual --}}
                    <div class="pt-2 border-t border-base-200 space-y-2">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-bold text-xs">Variasi Satuan & Harga Jual *</p>
                                <p class="text-[11px] text-base-content/60">Isi konversi dalam satuan dasar ({{ $base_unit ?: 'unit' }})</p>
                            </div>
                            <button type="button" wire:click="addUnitRow" class="btn btn-xs btn-outline btn-primary rounded-lg">
                                + Satuan
                            </button>
                        </div>

                        @foreach ($units as $index => $unit)
                            <div wire:key="unit-row-{{ $index }}" class="p-2.5 rounded-xl bg-base-200/60 border border-base-300 space-y-2">
                                <div class="flex items-center justify-between">
                                    <label class="flex items-center gap-1.5 text-xs cursor-pointer">
                                        <input
                                            type="radio"
                                            name="default_unit"
                                            wire:click="setDefaultUnit({{ $index }})"
                                            {{ !empty($unit['is_default']) ? 'checked' : '' }}
                                            class="radio radio-primary radio-xs"
                                        />
                                        <span class="font-medium">Satuan Utama</span>
                                    </label>

                                    @if (count($units) > 1)
                                        <button type="button" wire:click="removeUnitRow({{ $index }})" class="text-xs text-error font-semibold">
                                            Hapus
                                        </button>
                                    @endif
                                </div>

                                <div class="grid grid-cols-12 gap-1.5">
                                    <div class="col-span-5">
                                        <input
                                            type="text"
                                            wire:model="units.{{ $index }}.unit_name"
                                            placeholder="1 Dus (40 Bks)"
                                            class="input input-bordered input-xs w-full bg-base-100 rounded-lg"
                                        />
                                    </div>
                                    <div class="col-span-3">
                                        <input
                                            type="number"
                                            wire:model="units.{{ $index }}.conversion_qty"
                                            min="1"
                                            placeholder="Isi"
                                            title="Jumlah dalam {{ $base_unit }}"
                                            class="input input-bordered input-xs w-full bg-base-100 rounded-lg"
                                        />
                                    </div>
                                    <div class="col-span-4">
                                        <input
                                            type="number"
                                            wire:model="units.{{ $index }}.price"
                                            min="100"
                                            placeholder="Harga Rp"
                                            class="input input-bordered input-xs w-full bg-base-100 rounded-lg"
                                        />
                                    </div>
                                </div>
                                @error("units.{$index}.unit_name") <p class="text-error text-[11px]">{{ $message }}</p> @enderror
                                @error("units.{$index}.price") <p class="text-error text-[11px]">{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-2">
                        <button type="submit" wire:loading.attr="disabled" class="btn btn-primary btn-sm w-full rounded-xl font-bold">
                            Simpan Produk
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Modal Restok Cepat --}}
    @if ($restockProduct)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="bg-base-100 w-full max-w-sm rounded-2xl shadow-2xl p-5 space-y-3">
                <div class="flex items-center justify-between">
                    <h3 class="font-bold text-base">Restok Cepat</h3>
                    <button type="button" wire:click="$set('restockProductId', null)" class="btn btn-xs btn-circle btn-ghost">✕</button>
                </div>

                <p class="text-sm font-semibold">{{ $restockProduct->name }}</p>
                <p class="text-xs text-base-content/60">Stok saat ini: <strong>{{ $restockProduct->formatted_stock }}</strong></p>

                <form wire:submit="submitRestock" class="space-y-3">
                    <div>
                        <label class="label py-0.5 text-xs font-semibold">Satuan Barang Masuk</label>
                        <select wire:model="restockUnitId" class="select select-bordered select-sm w-full rounded-xl">
                            @foreach ($restockProduct->units as $u)
                                <option value="{{ $u->id }}">{{ $u->unit_name }} (+{{ $u->conversion_qty }} {{ $restockProduct->base_unit }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="label py-0.5 text-xs font-semibold">Jumlah Masuk</label>
                        <input type="number" wire:model="restockQty" min="1" class="input input-bordered input-sm w-full rounded-xl" />
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm w-full rounded-xl font-bold">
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
                            <label class="label py-0.5 text-xs font-semibold">Ikon</label>
                            <input type="text" wire:model="newCategoryIcon" class="input input-bordered input-sm w-full text-center rounded-xl" />
                        </div>
                        <div class="col-span-3">
                            <label class="label py-0.5 text-xs font-semibold">Nama Kategori</label>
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