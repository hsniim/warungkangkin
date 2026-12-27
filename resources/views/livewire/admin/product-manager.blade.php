<div class="space-y-3" x-data x-init="if (new URLSearchParams(location.search).get('filter') === 'low_stock') $wire.set('onlyLowStock', true)">
    {{-- Aksi --}}
    <div class="flex gap-2">
        <button type="button" wire:click="openCreateModal" class="shop-btn shop-btn-primary flex-1 sm:flex-none">
            <x-shop.icon name="plus" /> Tambah produk
        </button>
        <button type="button" wire:click="openCategoryModal" class="shop-btn shop-btn-quiet" title="Tambah, ubah nama, atau hapus kategori">
            <x-shop.icon name="edit" class="size-4" /> Kategori
        </button>
    </div>

    {{-- Pencarian & filter --}}
    <div class="admin-toolbar space-y-2">
        <label class="flex h-11 items-center gap-2.5 rounded-full border border-base-300 bg-base-100 px-4 focus-within:border-accent lg:h-10 lg:max-w-md lg:rounded-lg">
            <span class="sr-only">Cari produk</span>
            <x-shop.icon name="search" class="text-base-content/50" />
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama produk" class="min-w-0 flex-1 bg-transparent text-base outline-none">
        </label>

        @php
            $catOptions = collect([['label' => 'Semua kategori', 'click' => "\$wire.\$set('categoryFilter', '')", 'active' => $categoryFilter === '', 'default' => true]])
                ->concat($categories->map(fn ($cat) => [
                    'label' => trim($cat->icon . ' ' . $cat->name),
                    'click' => "\$wire.\$set('categoryFilter', '" . $cat->id . "')",
                    'active' => (string) $categoryFilter === (string) $cat->id,
                ]));
            $stockOptions = collect([
                ['label' => 'Semua stok', 'click' => "\$wire.\$set('onlyLowStock', false)", 'active' => ! $onlyLowStock, 'default' => true],
                ['label' => 'Stok menipis (' . $lowStockCount . ')', 'click' => "\$wire.\$set('onlyLowStock', true)", 'active' => (bool) $onlyLowStock],
            ]);
        @endphp
        <div class="flex flex-wrap items-center gap-2">
            <x-shop.dropdown label="Kategori" title="Kategori produk" :options="$catOptions" />
            <x-shop.dropdown label="Stok" title="Kondisi stok" :options="$stockOptions" />
        </div>
    </div>

    {{-- Daftar produk --}}
    <div class="grid grid-cols-1 items-start gap-3 lg:grid-cols-2 xl:hidden" wire:loading.class="opacity-50" wire:target="search, categoryFilter, onlyLowStock">
        @forelse ($products as $product)
            @php $isLow = $product->stock_qty <= $product->min_stock_alert; @endphp

            <article wire:key="adm-prod-{{ $product->id }}" class="shop-card {{ $isLow ? '!border-warning' : '' }}">
                <div class="flex items-start gap-3">
                    <div class="grid size-16 shrink-0 place-items-center overflow-hidden rounded-xl bg-base-200">
                        @if ($product->image_path)
                            <button type="button" data-zoom data-zoom-title="{{ $product->name }}" class="size-full cursor-zoom-in" aria-label="Perbesar foto {{ $product->name }}"><img src="{{ asset('storage/' . $product->image_path) }}" alt="" loading="lazy" class="size-full object-cover {{ $product->is_active ? '' : 'grayscale' }}"></button>
                        @else
                            <span class="text-3xl">{{ $product->category->icon ?? '📦' }}</span>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <h2 class="line-clamp-2 text-sm font-bold leading-snug">{{ $product->name }}</h2>
                        <p class="truncate text-xs text-base-content/55">{{ $product->category->name }}</p>
                        <p class="mt-1 flex flex-wrap items-center gap-1.5">
                            <span class="shop-pill {{ $isLow ? 'bg-warning/25 text-warning-content' : 'bg-accent/12 text-primary' }}">
                                {{ $isLow ? 'Menipis: ' : 'Stok ' }}{{ $product->formatted_stock }}
                            </span>
                            @unless ($product->is_active)
                                <span class="shop-pill bg-base-300">Disembunyikan</span>
                            @endunless
                        </p>
                    </div>
                </div>

                <ul class="mt-3 divide-y divide-base-300 rounded-xl border border-base-300 text-[13px]">
                    @foreach ($product->units as $unit)
                        @php $unitAvailable = $unit->conversion_qty > 0 ? (int) floor($product->stock_qty / $unit->conversion_qty) : 0; @endphp
                        <li class="flex items-center gap-3 px-3 py-2">
                            <span class="min-w-0 flex-1 truncate">{{ $unit->unit_name }}</span>
                            <strong>Rp{{ number_format($unit->price, 0, ',', '.') }}</strong>
                            <span class="w-14 text-right text-xs font-semibold {{ $unitAvailable > 0 ? 'text-base-content/55' : 'text-error' }}">{{ $unitAvailable > 0 ? 'sisa ' . $unitAvailable : 'habis' }}</span>
                        </li>
                    @endforeach
                </ul>

                <x-admin.product-actions :product="$product" class="mt-3" />
                <button type="button" wire:click="toggleActive({{ $product->id }})" class="mt-1 w-full cursor-pointer py-2 text-xs font-semibold text-base-content/55">
                    {{ $product->is_active ? 'Sembunyikan dari katalog' : 'Tampilkan di katalog' }}
                </button>
            </article>
        @empty
            <x-admin.empty icon="box" title="Tidak ada produk yang cocok" text="Ubah kata kunci atau filter, atau tambah produk baru." />
        @endforelse
    </div>

    {{-- Desktop: tabel produk --}}
    <div class="hidden xl:block" wire:loading.class="opacity-50" wire:target="search, categoryFilter, onlyLowStock">
        @if ($products->isEmpty())
            <x-admin.empty icon="box" title="Tidak ada produk yang cocok" text="Ubah kata kunci atau filter, atau tambah produk baru." />
        @else
            <div class="admin-panel">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Stok</th>
                            <th>Satuan &amp; harga</th>
                            <th>Katalog</th>
                            <th class="!text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            @php $isLow = $product->stock_qty <= $product->min_stock_alert; @endphp
                            <tr wire:key="row-prod-{{ $product->id }}">
                                <td>
                                    <div class="flex items-center gap-3">
                                        <div class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-lg bg-base-200">
                                            @if ($product->image_path)
                                                <button type="button" data-zoom data-zoom-title="{{ $product->name }}" class="size-full cursor-zoom-in" aria-label="Perbesar foto {{ $product->name }}"><img src="{{ asset('storage/' . $product->image_path) }}" alt="" loading="lazy" class="size-full object-cover {{ $product->is_active ? '' : 'grayscale' }}"></button>
                                            @else
                                                <span class="text-2xl">{{ $product->category->icon ?? '📦' }}</span>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-bold">{{ $product->name }}</p>
                                            <p class="text-xs text-base-content/55">{{ $product->category->name }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <span class="shop-pill {{ $isLow ? 'bg-warning/25 text-warning-content' : 'bg-accent/12 text-primary' }}">
                                        {{ $isLow ? 'Menipis: ' : '' }}{{ $product->formatted_stock }}
                                    </span>
                                </td>
                                <td>
                                    <ul class="space-y-0.5">
                                        @foreach ($product->units as $unit)
                                            @php $unitAvailable = $unit->conversion_qty > 0 ? (int) floor($product->stock_qty / $unit->conversion_qty) : 0; @endphp
                                            <li class="flex items-baseline gap-3">
                                                <span class="min-w-24 flex-1">{{ $unit->unit_name }}</span>
                                                <strong class="whitespace-nowrap tabular-nums">Rp{{ number_format($unit->price, 0, ',', '.') }}</strong>
                                                <span class="w-14 whitespace-nowrap text-right text-xs {{ $unitAvailable > 0 ? 'text-base-content/50' : 'font-semibold text-error' }}">{{ $unitAvailable > 0 ? 'sisa ' . $unitAvailable : 'habis' }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td>
                                    <label class="flex cursor-pointer items-center gap-2 text-xs font-semibold">
                                        <input type="checkbox" wire:click="toggleActive({{ $product->id }})" @checked($product->is_active) class="toggle toggle-primary toggle-sm" aria-label="Tampilkan {{ $product->name }} di katalog">
                                        {{ $product->is_active ? 'Tampil' : 'Disembunyikan' }}
                                    </label>
                                </td>
                                <td>
                                    <x-admin.product-actions :product="$product" table />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{ $products->links('components.admin.pagination') }}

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

        <x-admin.modal
            :title="$editingProductId ? 'Ubah produk' : 'Produk baru'"
            subtitle="Isi 3 bagian: barang, harga, stok"
            close="$set('showProductModal', false)"
            confirm-close="Isian yang belum disimpan akan hilang."
            :backdrop="false"
            :wide="true"
        >
                <form id="product-form" wire:submit="saveProduct" class="space-y-5" novalidate>
                    {{-- Bagian 1: Identitas Barang --}}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <p class="shop-title">1. Barang</p>
                            <label class="flex items-center gap-2 text-xs cursor-pointer">
                                <span class="font-medium">Tampil di Katalog</span>
                                <input type="checkbox" wire:model="is_active" class="toggle toggle-primary toggle-sm" />
                            </label>
                        </div>

                        <div>
                            <label class="shop-label">Nama Produk *</label>
                            <input
                                type="text"
                                wire:model="name"
                                placeholder="Contoh: Indomie Mi Goreng Original 85g / Beras Ramos"
                                class="shop-input"
                            />
                            @error('name') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="shop-label">Kategori *</label>
                            <x-shop.select
                                model="category_id"
                                :value="$category_id"
                                title="Pilih kategori"
                                placeholder="Pilih kategori"
                                :options="$categories->map(fn ($cat) => ['value' => $cat->id, 'label' => trim($cat->icon . ' ' . $cat->name)])->values()"
                            />
                        </div>

                        {{-- Pilihan Tipe Barang (Hanya saat Tambah Baru, terkunci saat Edit) --}}
                        @if (! $editingProductId)
                            <div class="space-y-2">
                                <label class="shop-label">Cara Hitung Stok Barang Ini *</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <button
                                        type="button"
                                        wire:click="setProductType('unit')"
                                        class="p-2.5 rounded-xl border text-left transition cursor-pointer {{ $productType === 'unit' ? 'border-primary bg-primary/10' : 'border-base-300 bg-base-100' }}"
                                    >
                                        <p class="font-bold text-xs">Satuan / kemasan</p>
                                        <p class="text-[11px] text-base-content/60 mt-0.5">Pcs, bungkus, renceng, dus, botol</p>
                                    </button>

                                    <button
                                        type="button"
                                        wire:click="setProductType('weight')"
                                        class="p-2.5 rounded-xl border text-left transition cursor-pointer {{ $productType === 'weight' ? 'border-primary bg-primary/10' : 'border-base-300 bg-base-100' }}"
                                    >
                                        <p class="font-bold text-xs">Timbangan (gram / kg)</p>
                                        <p class="text-[11px] text-base-content/60 mt-0.5">Beras, telur curah, gula kiloan</p>
                                    </button>
                                </div>

                                @if ($productType === 'unit')
                                    <div class="pt-1 space-y-1.5">
                                        <label class="shop-label">Satuan Terkecil Barang Ini *</label>
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach (['pcs', 'bungkus', 'sachet', 'botol', 'pouch', 'butir'] as $preset)
                                                <button
                                                    type="button"
                                                    wire:click="$set('base_unit', '{{ $preset }}')"
                                                    class="shop-chip {{ strtolower($base_unit) === $preset ? 'shop-chip-active' : '' }}"
                                                >
                                                    {{ $preset }}
                                                </button>
                                            @endforeach
                                        </div>
                                        <input
                                            type="text"
                                            wire:model.live.debounce.400ms="base_unit"
                                            placeholder="Atau ketik satuan terkecil lainnya..."
                                            class="shop-input mt-1"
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
                            <label class="shop-label">Deskripsi Produk (Opsional)</label>
                            <textarea
                                wire:model="description"
                                rows="2"
                                placeholder="Tulis keterangan kualitas barang, ukuran kemasan, atau catatan untuk pembeli..."
                                class="shop-input"
                            ></textarea>
                        </div>

                        <div>
                            <label class="shop-label">Kata Kunci / Alias Pencarian (Opsional)</label>
                            <input
                                type="text"
                                wire:model="search_keywords"
                                maxlength="255"
                                placeholder="indomi, mie instan, odol, micin, aqua gelas"
                                class="shop-input"
                            >
                            <p class="mt-1 text-xs text-base-content/55">Istilah sehari-hari yang sering diketik pembeli, pisahkan dengan koma. Pembeli yang mengetik kata ini akan menemukan produknya.</p>
                            @error('search_keywords') <p class="shop-error">{{ $message }}</p> @enderror
                        </div>

                        {{-- Foto produk: maksimal 3, otomatis dikompres --}}
                        @php
                            $photoCount = count($savedImages) + count($newPhotos);
                        @endphp
                        <div
                            x-data="{
                                compressing: false,
                                async handleProductPhoto(event) {
                                    const files = [...event.target.files];
                                    event.target.value = '';
                                    if (!files.length) return;
                                    this.compressing = true;
                                    for (const rawFile of files) {
                                        const compressed = await window.warungCompressImage(rawFile, 1024, 0.8);
                                        await new Promise((done) => $wire.upload('photo', compressed, done, done));
                                    }
                                    this.compressing = false;
                                }
                            }"
                        >
                            <div class="flex items-baseline justify-between gap-2">
                                <label class="shop-label">Foto Produk (maks. 3)</label>
                                <span class="text-xs font-semibold text-base-content/55">{{ $photoCount }}/3</span>
                            </div>

                            <div class="grid grid-cols-3 gap-2">
                                @foreach ($savedImages as $i => $path)
                                    <div class="relative aspect-square" wire:key="saved-photo-{{ $path }}">
                                        <button type="button" data-zoom data-zoom-title="Foto produk" class="block size-full cursor-zoom-in" aria-label="Perbesar foto {{ $i + 1 }}">
                                            <img src="{{ asset('storage/' . $path) }}" alt="Foto produk {{ $i + 1 }}" class="size-full rounded-xl border border-base-300 object-cover">
                                        </button>
                                        @if ($i === 0)
                                            <span class="pointer-events-none absolute bottom-1.5 left-1.5 rounded-md bg-neutral/75 px-1.5 py-0.5 text-[10px] font-semibold text-neutral-content">Utama</span>
                                        @endif
                                        <button type="button" wire:click="removeSavedImage({{ $i }})" class="absolute -right-2 -top-2 grid size-7 cursor-pointer place-items-center rounded-full bg-neutral text-neutral-content" aria-label="Hapus foto {{ $i + 1 }}">
                                            <x-shop.icon name="x" class="size-3.5" />
                                        </button>
                                    </div>
                                @endforeach

                                @foreach ($newPhotos as $j => $newPhoto)
                                    <div class="relative aspect-square" wire:key="new-photo-{{ $j }}-{{ $newPhoto->getFilename() }}">
                                        <button type="button" data-zoom data-zoom-title="Foto produk" class="block size-full cursor-zoom-in" aria-label="Perbesar foto baru {{ $j + 1 }}">
                                            <img src="{{ $newPhoto->temporaryUrl() }}" alt="Foto baru {{ $j + 1 }}" class="size-full rounded-xl border border-base-300 object-cover">
                                        </button>
                                        @if (count($savedImages) === 0 && $j === 0)
                                            <span class="pointer-events-none absolute bottom-1.5 left-1.5 rounded-md bg-neutral/75 px-1.5 py-0.5 text-[10px] font-semibold text-neutral-content">Utama</span>
                                        @endif
                                        <button type="button" wire:click="removeNewPhoto({{ $j }})" class="absolute -right-2 -top-2 grid size-7 cursor-pointer place-items-center rounded-full bg-neutral text-neutral-content" aria-label="Hapus foto baru {{ $j + 1 }}">
                                            <x-shop.icon name="x" class="size-3.5" />
                                        </button>
                                    </div>
                                @endforeach

                                @if ($photoCount < 3)
                                    <label class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-dashed border-base-300 bg-base-100 text-xs font-semibold text-base-content/70 has-focus-visible:outline-2 has-focus-visible:outline-accent">
                                        <x-shop.icon name="camera" />
                                        <span>{{ $photoCount === 0 ? 'Pilih foto' : 'Tambah foto' }}</span>
                                        <input type="file" x-on:change="handleProductPhoto($event)" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
                                    </label>
                                @endif
                            </div>

                            <p x-show="compressing" style="display: none;" class="mt-1.5 text-[11px] text-info">Mengoptimalkan dan mengunggah foto...</p>
                            @error('photo') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                            @error('newPhotos.*') <p class="shop-error" data-error>{{ $message }}</p> @enderror

                            <div class="mt-2 rounded-xl border border-info/30 bg-info/10 p-2.5 text-[11px] leading-relaxed text-base-content/80">
                                <p class="font-semibold">Saran foto agar tampil rapi</p>
                                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                                    <li>Bentuk persegi (1:1), ideal 1024 × 1024 px, minimal 600 × 600 px.</li>
                                    <li>Format JPG, PNG, atau WebP. Semua otomatis diubah menjadi JPG ringan.</li>
                                    <li>Ukuran file maksimal 2 MB per foto. Foto HP yang lebih besar dikecilkan otomatis.</li>
                                    <li>Foto pertama jadi foto utama di katalog. Foto ke-2 dan ke-3 untuk sisi lain, isi, atau kemasan.</li>
                                    <li>Latar polos dan terang, produk di tengah, tanpa tulisan atau watermark.</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    {{-- Bagian 2: Variasi Satuan & Harga Jual --}}
                    <div class="pt-3 border-t border-base-200 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="shop-title">2. Satuan & harga jual</p>
                                <p class="text-[11px] text-base-content/60">Atur pilihan kemasan/ukuran yang tampil di pembeli</p>
                            </div>
                            <button type="button" wire:click="addUnitRow" class="shop-btn shop-btn-outline shop-btn-sm shrink-0">
                                + Tambah Satuan
                            </button>
                        </div>

                        {{-- Tombol Cepat Ukuran Timbangan (Jika tipe weight) --}}
                        @if ($productType === 'weight' || $base_unit === 'gram')
                            <div class="flex flex-wrap items-center gap-1.5 bg-base-200/60 p-2 rounded-xl">
                                <span class="text-[11px] font-semibold text-base-content/70 mr-1">Tambah Cepat:</span>
                                <button type="button" wire:click="addQuickWeightUnit('250 Gram (1/4 Kg)', 250)" class="shop-chip">+ 1/4 Kg</button>
                                <button type="button" wire:click="addQuickWeightUnit('500 Gram (1/2 Kg)', 500)" class="shop-chip">+ 1/2 Kg</button>
                                <button type="button" wire:click="addQuickWeightUnit('1 Kg', 1000)" class="shop-chip">+ 1 Kg</button>
                                <button type="button" wire:click="addQuickWeightUnit('5 Kg', 5000)" class="shop-chip">+ 5 Kg</button>
                                <button type="button" wire:click="addQuickWeightUnit('1 Karung (25 Kg)', 25000)" class="shop-chip">+ 25 Kg</button>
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
                                            class="radio radio-primary radio-sm"
                                        />
                                        <span class="font-bold">Satuan #{{ $index + 1 }} {{ !empty($unit['is_default']) ? '(Harga Utama di Katalog)' : '' }}</span>
                                    </label>

                                    @if (count($units) > 1)
                                        @if (! empty($unit['has_orders']))
                                            <button type="button" wire:key="del-used-{{ $index }}" x-on:click="$store.dialog.ask({ title: 'Hapus satuan ini?', text: 'Satuan ini pernah dipakai di nota pesanan lama.', ok: 'Ya, hapus', danger: true, action: () => $wire.removeUnitRow({{ $index }}) })" class="shop-btn shop-btn-sm text-error">Hapus</button>
                                        @else
                                            <button type="button" wire:key="del-{{ $index }}" wire:click="removeUnitRow({{ $index }})" class="shop-btn shop-btn-sm text-error">Hapus</button>
                                        @endif
                                    @endif
                                </div>

                                <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 [&>div:first-child]:col-span-2 sm:[&>div:first-child]:col-span-1">
                                    <div>
                                        <label class="shop-label">
                                            Nama Satuan Jual *
                                        </label>
                                        <input
                                            type="text"
                                            wire:model.live.debounce.400ms="units.{{ $index }}.unit_name"
                                            placeholder="Cth: 1 Dus (40 Bks)"
                                            class="shop-input"
                                        />
                                    </div>

                                    <div>
                                        <label class="shop-label">
                                            Isi ({{ $base_unit ?: 'unit' }}) *
                                        </label>
                                        <input
                                            type="number"
                                            inputmode="numeric"
                                            wire:model.live.debounce.400ms="units.{{ $index }}.conversion_qty"
                                            min="1"
                                            placeholder="Cth: 40"
                                            class="shop-input"
                                        />
                                    </div>

                                    <div>
                                        <label class="shop-label">
                                            Harga Jual (Rp) *
                                        </label>
                                        <input
                                            type="number"
                                            inputmode="numeric"
                                            wire:model.live.debounce.400ms="units.{{ $index }}.price"
                                            min="100"
                                            placeholder="Cth: 126000"
                                            class="shop-input"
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
                                        Periksa kembali: Harga satuan besar ini (Rp {{ number_format($pricePerBase, 0, ',', '.') }}/{{ $base_unit }}) lebih mahal daripada harga eceran (Rp {{ number_format($smallestUnitPricePerBase, 0, ',', '.') }}/{{ $base_unit }}).
                                    </p>
                                @endif

                                @error("units.{$index}.unit_name") <p class="shop-error" data-error>{{ $message }}</p> @enderror
                                @error("units.{$index}.conversion_qty") <p class="shop-error" data-error>{{ $message }}</p> @enderror
                                @error("units.{$index}.price") <p class="shop-error" data-error>{{ $message }}</p> @enderror
                            </div>
                        @endforeach
                    </div>

                    {{-- Bagian 3: Stok Gudang (Berbeda antara Tambah Baru vs Edit Produk) --}}
                    <div class="pt-3 border-t border-base-200 space-y-3">
                        <p class="shop-title">3. Stok gudang</p>

                        @if (! $editingProductId)
                            {{-- Mode Tambah Produk Baru: Hitung Stok Awal Otomatis --}}
                            <div class="p-3 rounded-xl bg-base-200/60 border border-base-300 space-y-2.5">
                                <p class="text-xs font-semibold">Input Stok Awal (Otomatis Dikonversi)</p>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="shop-label">Satuan Input Stok</label>
                                        @php
                                            $stockUnitOptions = collect([['value' => 'base', 'label' => 'Satuan Dasar (' . ($base_unit ?: 'unit') . ')']])
                                                ->concat(collect($units)->filter(fn ($u) => ! empty($u['unit_name']))->map(fn ($u, $idx) => [
                                                    'value' => (string) $idx,
                                                    'label' => $u['unit_name'] . ' (' . number_format((int) ($u['conversion_qty'] ?? 1), 0, ',', '.') . ' ' . $base_unit . ')',
                                                ])->values());
                                        @endphp
                                        <x-shop.select model="initialStockUnitIndex" :value="$initialStockUnitIndex" :live="true" title="Satuan input stok" placeholder="Pilih satuan" :options="$stockUnitOptions" />
                                    </div>

                                    <div>
                                        <label class="shop-label">Jumlah Stok Awal</label>
                                        <input
                                            type="number"
                                            inputmode="numeric"
                                            wire:model.live.debounce.400ms="initialStockMultiplier"
                                            min="0"
                                            class="shop-input"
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
                                @error('initialStockMultiplier') <p class="shop-error" data-error>{{ $message }}</p> @enderror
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
                                        <input type="checkbox" wire:model.live="enableStockCorrection" class="checkbox checkbox-warning checkbox-sm" />
                                        <span class="font-semibold text-warning-content">Koreksi Opname</span>
                                    </label>
                                </div>

                                @if (! $enableStockCorrection)
                                    <p class="text-[11px] text-base-content/60">
                                        Untuk menambah stok barang kulakan, gunakan tombol <strong>Restok</strong> di halaman daftar produk agar tercatat rapi di riwayat.
                                    </p>
                                @else
                                    <div class="pt-2 border-t border-base-300 space-y-2">
                                        <div>
                                            <label class="shop-label">
                                                Stok Fisik Sebenarnya ({{ $base_unit }}) *
                                            </label>
                                            <input
                                                type="number"
                                            inputmode="numeric"
                                                wire:model="correctedStockQty"
                                                min="0"
                                                class="shop-input"
                                            />
                                            @error('correctedStockQty') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                                        </div>

                                        <div>
                                            <label class="shop-label">Alasan Koreksi Stok *</label>
                                            <input
                                                type="text"
                                                wire:model="correctionReason"
                                                placeholder="Contoh: Selisih hitung rak / 2 bungkus rusak"
                                                class="shop-input"
                                            />
                                            @error('correctionReason') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div>
                            <label class="shop-label">Batas Peringatan Stok Menipis ({{ $base_unit }}) *</label>
                            <input
                                type="number"
                                            inputmode="numeric"
                                wire:model="min_stock_alert"
                                min="0"
                                class="shop-input"
                            />
                            <p class="text-[11px] text-base-content/60 mt-1">
                                Produk akan ditandai kuning jika sisa stok &le; angka ini.
                            </p>
                            @error('min_stock_alert') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                        </div>
                    </div>

                </form>

            <x-slot:footer>
                <button type="button" x-on:click="$store.dialog.ask({ title: 'Tutup formulir?', text: 'Isian yang belum disimpan akan hilang.', ok: 'Tutup', cancel: 'Lanjut isi', danger: true, action: () => $wire.set('showProductModal', false) })" class="shop-btn shop-btn-quiet">Batal</button>
                <button type="submit" form="product-form" wire:loading.attr="disabled" wire:target="saveProduct, photo" class="shop-btn shop-btn-primary flex-1">
                    <span wire:loading wire:target="saveProduct" class="loading loading-spinner loading-xs"></span>
                    Simpan produk
                </button>
            </x-slot:footer>
        </x-admin.modal>
    @endif

    {{-- Modal Restok Cepat dengan Indikator Stok per Satuan --}}
    @if ($restockProduct)
        @php
            $selectedRestockUnit = $restockProduct->units->firstWhere('id', $restockUnitId) ?? $restockProduct->units->first();
            $validRestockQty = (is_numeric($restockQty) && (int) $restockQty > 0) ? (int) $restockQty : 0;
            $addedBaseAmount = $selectedRestockUnit ? ($selectedRestockUnit->conversion_qty * $validRestockQty) : 0;
            $projectedBaseStock = $restockProduct->stock_qty + $addedBaseAmount;
        @endphp

        <x-admin.modal title="Restok" :subtitle="$restockProduct->name" close="$set('restockProductId', null)">
            <form id="restock-form" wire:submit="submitRestock" novalidate class="space-y-4">
                <p class="text-[13px] text-base-content/60">Stok saat ini <strong class="text-base-content">{{ $restockProduct->formatted_stock }}</strong></p>

                <fieldset>
                    <legend class="shop-label">Satuan barang masuk</legend>
                    <div class="space-y-2">
                        @foreach ($restockProduct->units as $u)
                            @php $availUnit = $u->conversion_qty > 0 ? (int) floor($restockProduct->stock_qty / $u->conversion_qty) : 0; @endphp
                            <label wire:key="ru-{{ $u->id }}" class="flex cursor-pointer items-center gap-3 rounded-xl border border-base-300 px-3 py-2.5 has-checked:border-accent has-checked:bg-accent/8">
                                <input type="radio" wire:model.live="restockUnitId" value="{{ $u->id }}" class="radio radio-primary radio-sm">
                                <span class="min-w-0 flex-1">
                                    <span class="block text-[13px] font-bold">{{ $u->unit_name }}</span>
                                    <span class="block text-xs text-base-content/55">isi {{ number_format($u->conversion_qty, 0, ',', '.') }} {{ $restockProduct->base_unit }}</span>
                                </span>
                                <span class="text-xs text-base-content/55">sisa {{ $availUnit }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div>
                    <label for="restockQty" class="shop-label">Jumlah masuk</label>
                    <input id="restockQty" type="number"
                                            inputmode="numeric" inputmode="numeric" wire:model.live.debounce.250ms="restockQty" min="1" class="shop-input text-center !text-xl font-extrabold">
                    <div class="mt-2 grid grid-cols-4 gap-2">
                        @foreach ([1, 5, 10, 24] as $preset)
                            <button type="button" wire:click="$set('restockQty', {{ $preset }})" class="shop-chip justify-center">{{ $preset }}</button>
                        @endforeach
                    </div>
                    @error('restockQty') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>

                @if ($selectedRestockUnit && $validRestockQty > 0)
                    <div class="rounded-xl bg-accent/10 p-3">
                        <p class="text-xs text-base-content/65">Masuk +{{ number_format($addedBaseAmount, 0, ',', '.') }} {{ $restockProduct->base_unit }}. Stok menjadi</p>
                        <p class="text-lg font-extrabold text-primary">
                            {{ number_format($projectedBaseStock, 0, ',', '.') }} {{ $restockProduct->base_unit }}
                            @if ($restockProduct->base_unit === 'gram' && $projectedBaseStock >= 1000)
                                ({{ rtrim(rtrim(number_format($projectedBaseStock / 1000, 2, ',', '.'), '0'), ',') }} kg)
                            @endif
                        </p>
                    </div>
                @endif
            </form>

            <x-slot:footer>
                <button type="submit" form="restock-form" wire:loading.attr="disabled" wire:target="submitRestock" class="shop-btn shop-btn-primary flex-1">Tambahkan ke stok</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif

    {{-- Riwayat mutasi stok --}}
    @if ($historyProduct)
        <x-admin.modal title="Riwayat stok" :subtitle="$historyProduct->name" close="$set('historyProductId', null)">
            <div class="divide-y divide-base-300">
                @forelse ($historyProduct->stockLogs as $log)
                    <div class="flex items-start justify-between gap-3 py-3 first:pt-0">
                        <div class="min-w-0">
                            <p class="text-[13px] font-bold">{{ $log->type_label }}</p>
                            @if ($log->reference)
                                <p class="text-xs text-base-content/70">{{ $log->reference }}</p>
                            @endif
                            @if ($log->notes)
                                <p class="text-xs text-base-content/70">{{ $log->notes }}</p>
                            @endif
                            <p class="text-[11px] text-base-content/50">{{ $log->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</p>
                        </div>
                        <div class="shrink-0 text-right">
                            <p class="text-sm font-extrabold {{ $log->qty_change >= 0 ? 'text-primary' : 'text-error' }}">
                                {{ $log->qty_change >= 0 ? '+' : '' }}{{ number_format($log->qty_change, 0, ',', '.') }} {{ $historyProduct->base_unit }}
                            </p>
                            <p class="text-[11px] text-base-content/55">sisa {{ number_format($log->stock_after, 0, ',', '.') }}</p>
                        </div>
                    </div>
                @empty
                    <p class="py-6 text-center text-sm text-base-content/55">Belum ada catatan stok untuk produk ini.</p>
                @endforelse
            </div>
        </x-admin.modal>
    @endif

    {{-- Kelola kategori --}}
    @if ($showCategoryModal)
        <x-admin.modal title="Kelola kategori" subtitle="Tambah, ubah nama, atau hapus" close="$set('showCategoryModal', false)">
            <form id="category-form" wire:submit="saveCategory" novalidate class="rounded-2xl bg-base-200 p-3">
                <p class="mb-2.5 text-[13px] font-extrabold">{{ $editingCategoryId ? 'Ubah kategori' : 'Tambah kategori' }}</p>
                <div class="grid grid-cols-4 gap-2.5">
                    <div>
                        <label for="catIcon" class="shop-label">Ikon</label>
                        <input id="catIcon" type="text" wire:model="newCategoryIcon" class="shop-input text-center">
                    </div>
                    <div class="col-span-3">
                        <label for="catName" class="shop-label">Nama kategori</label>
                        <input id="catName" type="text" wire:model="newCategoryName" placeholder="Misal: Bumbu dapur" class="shop-input">
                    </div>
                </div>
                @error('newCategoryName') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                @error('newCategoryIcon') <p class="shop-error" data-error>{{ $message }}</p> @enderror

                <div class="mt-3 flex gap-2">
                    @if ($editingCategoryId)
                        <button type="button" wire:click="resetCategoryForm" class="shop-btn shop-btn-quiet shop-btn-sm">Batal</button>
                    @endif
                    <button type="submit" wire:loading.attr="disabled" wire:target="saveCategory" class="shop-btn shop-btn-primary shop-btn-sm flex-1">
                        {{ $editingCategoryId ? 'Simpan perubahan' : 'Tambah kategori' }}
                    </button>
                </div>
            </form>

            <ul class="mt-3 divide-y divide-base-300">
                @forelse ($categories as $cat)
                    <li wire:key="manage-cat-{{ $cat->id }}" class="py-2.5">
                        <div class="flex items-center gap-3">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-base-200 text-xl">{{ $cat->icon }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[13px] font-bold">{{ $cat->name }}</p>
                                <p class="text-xs text-base-content/55">{{ $cat->products_count }} produk</p>
                            </div>
                            <button type="button" wire:click="editCategory({{ $cat->id }})" class="shop-iconbtn text-base-content/70" aria-label="Ubah kategori {{ $cat->name }}" title="Ubah">
                                <x-shop.icon name="edit" class="size-4" />
                            </button>
                            <button type="button" wire:click="confirmDeleteCategory({{ $cat->id }})" class="shop-iconbtn -ml-2 text-error" aria-label="Hapus kategori {{ $cat->name }}" title="Hapus">
                                <x-shop.icon name="trash" class="size-4" />
                            </button>
                        </div>

                        @if ($deletingCategoryId === $cat->id)
                            <div class="mt-2 rounded-xl bg-error/8 p-3">
                                <p class="text-[13px] font-semibold">Hapus kategori {{ $cat->name }}?</p>

                                @if ($cat->products_count > 0 && $categories->count() < 2)
                                    <p class="mt-1 text-xs text-base-content/65">Kategori ini masih berisi produk dan belum ada kategori lain untuk menampungnya. Tambahkan kategori lain dulu.</p>
                                @elseif ($cat->products_count > 0)
                                    <label for="moveTo" class="mt-2 block text-xs text-base-content/65">{{ $cat->products_count }} produk di dalamnya dipindahkan ke:</label>
                                    <x-shop.select
                                        class="mt-1"
                                        id="moveTo"
                                        model="moveToCategoryId"
                                        :value="$moveToCategoryId"
                                        title="Kategori tujuan"
                                        placeholder="Pilih kategori tujuan"
                                        :options="$categories->where('id', '!=', $cat->id)->map(fn ($target) => ['value' => $target->id, 'label' => trim($target->icon . ' ' . $target->name)])->values()"
                                    />
                                    @error('moveToCategoryId') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                                @endif

                                <div class="mt-2.5 flex gap-2">
                                    <button type="button" wire:click="resetCategoryForm" class="shop-btn shop-btn-quiet shop-btn-sm flex-1">Tidak jadi</button>
                                    @if ($cat->products_count === 0 || $categories->count() > 1)
                                        <button type="button" wire:click="deleteCategory" wire:loading.attr="disabled" class="shop-btn shop-btn-sm flex-1 bg-error text-error-content">Ya, hapus</button>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-base-content/55">Belum ada kategori.</li>
                @endforelse
            </ul>
        </x-admin.modal>
    @endif
</div>