<div class="space-y-3 pb-40">
    {{-- Top Navigation Bar --}}
    <div class="flex items-center justify-between gap-2 pt-0.5">
        <a href="{{ route('home') }}" wire:navigate class="btn btn-sm bg-base-100 border-base-300 rounded-xl gap-1.5 font-semibold shadow-2xs">
            <span>←</span>
            <span class="text-xs">Katalog</span>
        </a>

        <span class="badge bg-base-100 border-base-300 text-xs font-semibold py-3 px-3 shadow-2xs truncate">
            {{ $product->category->icon ?? '📦' }} {{ $product->category->name }}
        </span>

        <button
            type="button"
            x-on:click="$dispatch('open-cart')"
            class="btn btn-sm btn-circle bg-base-100 border-base-300 shadow-2xs relative"
            title="Buka Keranjang"
        >
            🛒
            @if ($totalCartItems > 0)
                <span class="badge badge-primary badge-xs font-extrabold absolute -top-1 -right-1">
                    {{ $totalCartItems }}
                </span>
            @endif
        </button>
    </div>

    {{-- 1. Kartu Utama Produk: Foto + Harga + Judul + Rating --}}
    <div class="bg-base-100 rounded-2xl border border-base-200 shadow-2xs overflow-hidden">
        <div class="relative h-60 sm:h-68 w-full bg-gradient-to-b from-base-200/40 to-base-200/80 flex items-center justify-center p-5">
            @if ($product->image_path)
                <img
                    src="/storage/{{ ltrim($product->image_path, '/') }}"
                    alt="{{ $product->name }}"
                    class="w-full h-full object-contain drop-shadow-xs"
                >
            @else
                <span class="text-7xl select-none">{{ $product->category->icon ?? '📦' }}</span>
            @endif

            {{-- Pill Status Stok di Pojok Bawah Foto --}}
            <div class="absolute bottom-3 left-3">
                @if ($product->stock_qty > 0)
                    <span class="inline-flex items-center gap-1.5 bg-base-100/95 backdrop-blur px-2.5 py-1 rounded-full text-[11px] font-bold text-success border border-success/30 shadow-2xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-success"></span>
                        Tersedia {{ $product->formatted_stock }}
                    </span>
                @else
                    <span class="inline-flex items-center gap-1.5 bg-error text-error-content px-2.5 py-1 rounded-full text-[11px] font-bold shadow-2xs">
                        Stok Habis
                    </span>
                @endif
            </div>
        </div>

        <div class="p-4 space-y-2 border-t border-base-200">
            {{-- Harga Utama & Satuan --}}
            @if ($selectedUnit)
                <div class="flex items-baseline justify-between gap-2">
                    <div>
                        <span class="text-2xl font-black tracking-tight text-base-content">
                            Rp {{ number_format($selectedUnit->price, 0, ',', '.') }}
                        </span>
                        <span class="text-xs font-medium text-base-content/60">/ {{ $selectedUnit->unit_name }}</span>
                    </div>

                    @if ($qty > 1)
                        <span class="text-xs font-bold text-primary bg-primary/10 px-2.5 py-1 rounded-lg">
                            {{ $qty }}x = Rp {{ number_format($selectedUnit->price * $qty, 0, ',', '.') }}
                        </span>
                    @endif
                </div>
            @endif

            {{-- Nama Produk --}}
            <h1 class="font-bold text-base sm:text-lg leading-snug text-base-content">
                {{ $product->name }}
            </h1>

            {{-- Baris Metrik E-Commerce (Terjual · Rating · Metode Ambil) --}}
            <div class="flex flex-wrap items-center gap-2 pt-1 text-xs text-base-content/70">
                <span>Terjual <strong class="text-base-content">{{ number_format((int) $product->sold_count, 0, ',', '.') }}</strong></span>
                <span class="text-base-content/30">•</span>
                <a href="#ulasan" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-base-200/80 hover:bg-base-200 transition">
                    <span class="text-warning">★</span>
                    @if ($product->reviews_count > 0)
                        <strong class="text-base-content">{{ number_format((float) $product->rating_avg, 1, ',', '.') }}</strong>
                        <span>({{ $product->reviews_count }})</span>
                    @else
                        <span>Baru</span>
                    @endif
                </a>
                <span class="text-base-content/30">•</span>
                <span class="text-primary font-semibold">🏪 Ambil di Warung</span>
            </div>
        </div>
    </div>

    {{-- 2. Kartu Pilih Kemasan & Atur Jumlah (Rapat & Horizontal) --}}
    <div class="bg-base-100 p-4 rounded-2xl border border-base-200 shadow-2xs space-y-3.5">
        <div class="space-y-2">
            <div class="flex items-center justify-between">
                <p class="text-xs font-bold text-base-content">Pilih Kemasan / Satuan</p>
                <span class="text-[11px] text-base-content/60">{{ $product->units->count() }} pilihan</span>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach ($product->units as $unit)
                    @php
                        $unitAvail = $unit->conversion_qty > 0
                            ? (int) floor($product->stock_qty / $unit->conversion_qty)
                            : 0;
                        $isSelected = $selectedUnitId === $unit->id;
                    @endphp
                    <button
                        type="button"
                        wire:click="selectUnit({{ $unit->id }})"
                        @disabled($unitAvail <= 0)
                        class="relative px-3.5 py-2 rounded-xl border text-left transition cursor-pointer {{ $isSelected ? 'border-primary bg-primary/8 text-primary ring-1 ring-primary/30' : 'border-base-300 bg-base-100 hover:border-base-content/30' }} {{ $unitAvail <= 0 ? 'opacity-40 cursor-not-allowed' : '' }}"
                    >
                        <div class="flex items-center gap-1.5">
                            <span class="text-xs font-bold">{{ $unit->unit_name }}</span>
                            @if ($isSelected)
                                <span class="text-[10px] font-black">✓</span>
                            @endif
                        </div>
                        <p class="text-[11px] {{ $isSelected ? 'text-primary/85 font-semibold' : 'text-base-content/60' }}">
                            Rp {{ number_format($unit->price, 0, ',', '.') }}
                        </p>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Baris Horizontal Atur Jumlah & Subtotal --}}
        <div class="pt-3 border-t border-base-200 flex items-center justify-between gap-3">
            <div>
                <p class="text-xs font-bold text-base-content">Atur Jumlah</p>
                <p class="text-[11px] text-base-content/60">
                    Stok kemasan ini: <strong>{{ $maxAvailable }}</strong>
                </p>
            </div>

            {{-- Stepper Horizontal Rapi (Anti-Vertikal) --}}
            <div class="inline-flex items-center border border-base-300 rounded-xl bg-base-100 overflow-hidden shrink-0">
                <button
                    type="button"
                    wire:click="decrementQty"
                    @disabled($qty <= 1 || $maxAvailable <= 0)
                    class="w-9 h-9 flex items-center justify-center font-bold text-base hover:bg-base-200 disabled:opacity-35 cursor-pointer transition"
                >−</button>
                <span class="w-10 text-center font-extrabold text-sm select-none">
                    {{ $qty }}
                </span>
                <button
                    type="button"
                    wire:click="incrementQty"
                    @disabled($qty >= $maxAvailable || $maxAvailable <= 0)
                    class="w-9 h-9 flex items-center justify-center font-bold text-base hover:bg-base-200 disabled:opacity-35 cursor-pointer transition"
                >+</button>
            </div>
        </div>

        @if ($selectedUnit && $maxAvailable > 0)
            <div class="px-3 py-2 rounded-xl bg-base-200/60 flex items-center justify-between text-xs">
                <span class="text-base-content/70">Subtotal ({{ $qty }} {{ $selectedUnit->unit_name }})</span>
                <span class="font-extrabold text-sm text-base-content">
                    Rp {{ number_format($selectedUnit->price * $qty, 0, ',', '.') }}
                </span>
            </div>
        @endif
    </div>

    {{-- 3. Kartu Detail & Spesifikasi Produk --}}
    <div class="bg-base-100 p-4 rounded-2xl border border-base-200 shadow-2xs space-y-3">
        <h2 class="font-bold text-sm text-base-content">Detail Produk</h2>

        <div class="divide-y divide-base-200 text-xs">
            <div class="py-2 flex justify-between gap-4">
                <span class="text-base-content/60">Kategori</span>
                <span class="font-semibold text-primary">{{ $product->category->name }}</span>
            </div>
            <div class="py-2 flex justify-between gap-4">
                <span class="text-base-content/60">Satuan Dasar</span>
                <span class="font-semibold uppercase">{{ $product->base_unit }}</span>
            </div>
            <div class="py-2 flex justify-between gap-4">
                <span class="text-base-content/60">Stok Gudang</span>
                <span class="font-semibold">{{ $product->formatted_stock }}</span>
            </div>
            <div class="py-2 flex justify-between gap-4">
                <span class="text-base-content/60">Layanan</span>
                <span class="font-semibold">Pesan Online · Ambil di Warung</span>
            </div>
        </div>

        @if ($product->description)
            <div class="pt-2 border-t border-base-200 space-y-1">
                <p class="text-xs font-bold text-base-content/80">Keterangan</p>
                <p class="text-xs text-base-content/80 leading-relaxed whitespace-pre-line">{{ $product->description }}</p>
            </div>
        @endif
    </div>

    {{-- 4. Kartu Ulasan Pembeli (Highlight 3 Ulasan + Galeri Semua Ulasan) --}}
    <div id="ulasan" class="bg-base-100 p-4 rounded-2xl border border-base-200 shadow-2xs space-y-3.5">
        <div class="flex items-center justify-between gap-2">
            <h2 class="font-bold text-sm text-base-content">Ulasan Pembeli</h2>

            @if ($product->reviews_count > 0)
                <button
                    type="button"
                    wire:click="openAllReviews('all')"
                    class="text-xs font-bold text-primary hover:underline cursor-pointer"
                >
                    Lihat Semua ({{ $product->reviews_count }}) →
                </button>
            @endif
        </div>

        {{-- Ringkasan Skor Rating (Jika Sudah Ada Ulasan) --}}
        @if ($product->reviews_count > 0)
            <div class="p-3 rounded-xl bg-base-200/60 flex items-center gap-3">
                <div class="flex items-baseline gap-1 shrink-0">
                    <span class="text-warning text-lg">★</span>
                    <span class="text-2xl font-black text-base-content">{{ number_format((float) $product->rating_avg, 1, ',', '.') }}</span>
                    <span class="text-xs text-base-content/50">/ 5,0</span>
                </div>
                <div class="h-6 w-px bg-base-300"></div>
                <div class="text-xs">
                    <p class="font-bold text-base-content">Penilaian Pembeli Terverifikasi</p>
                    <p class="text-[11px] text-base-content/60">Berdasarkan {{ $product->reviews_count }} ulasan transaksi selesai</p>
                </div>
            </div>
        @else
            <p class="text-xs text-base-content/60">Belum ada ulasan untuk produk ini.</p>
        @endif

        {{-- Daftar 3 Ulasan Highlight --}}
        @if ($highlightReviews->isNotEmpty())
            <div class="divide-y divide-base-200">
                @foreach ($highlightReviews as $rev)
                    <div wire:key="hl-rev-{{ $rev->id }}" class="py-3 first:pt-1 last:pb-1 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-bold text-xs">{{ $rev->reviewer_name }}</span>
                                @if ($rev->is_verified_purchase)
                                    <span class="badge badge-xs badge-success badge-outline font-semibold">✓ Terverifikasi</span>
                                @endif
                            </div>
                            <span class="text-[11px] text-base-content/50">{{ $rev->created_at->diffForHumans() }}</span>
                        </div>

                        <div class="text-xs text-warning tracking-tight">
                            {{ str_repeat('★', $rev->rating) }}<span class="text-base-300">{{ str_repeat('★', 5 - $rev->rating) }}</span>
                        </div>

                        @if ($rev->comment)
                            <p class="text-xs text-base-content/85 leading-relaxed">{{ $rev->comment }}</p>
                        @endif

                        @if ($rev->image_path)
                            <div class="pt-1">
                                <img
                                    src="/storage/{{ ltrim($rev->image_path, '/') }}"
                                    alt="Foto ulasan {{ $rev->reviewer_name }}"
                                    wire:click="openLightbox('{{ $rev->image_path }}')"
                                    class="w-20 h-20 object-cover rounded-xl border border-base-300 cursor-pointer hover:opacity-90 transition"
                                >
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            @if ($product->reviews_count > 3)
                <button
                    type="button"
                    wire:click="openAllReviews('all')"
                    class="btn btn-outline btn-sm w-full rounded-xl font-bold"
                >
                    Lihat Semua Ulasan & Foto ({{ $product->reviews_count }})
                </button>
            @endif
        @endif

        {{-- Form Tulis Ulasan (Khusus Pembeli Terverifikasi dengan Pesanan Selesai) --}}
        <div class="pt-3 border-t border-base-200">
            @if ($eligibleOrderId)
                <div class="p-3.5 rounded-xl bg-primary/5 border border-primary/20 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-bold text-primary">
                            {{ $editingReviewId ? '✏️ Edit Ulasan Anda' : '⭐ Beri Ulasan Produk Ini' }}
                        </p>
                        <span class="badge badge-xs badge-ghost font-mono">Nota: {{ $eligibleOrderCode }}</span>
                    </div>

                    {{-- Pilihan Bintang (Default 5 Bintang) --}}
                    <div class="flex items-center gap-1">
                        @for ($star = 1; $star <= 5; $star++)
                            <button
                                type="button"
                                wire:click="$set('reviewRating', {{ $star }})"
                                class="text-2xl leading-none cursor-pointer transition hover:scale-110 {{ $star <= $reviewRating ? 'text-warning' : 'text-base-300' }}"
                            >★</button>
                        @endfor
                        <span class="text-xs font-semibold text-base-content/70 ml-2">
                            ({{ $reviewRating }} / 5)
                        </span>
                    </div>

                    <div>
                        <textarea
                            wire:model="reviewComment"
                            rows="2"
                            placeholder="Ceritakan kualitas barang atau pelayanan warung (opsional)..."
                            class="textarea textarea-bordered textarea-sm w-full bg-base-100 rounded-xl"
                        ></textarea>
                        @error('reviewComment') <p class="text-error text-xs mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    {{-- Upload Foto Ulasan (Auto-Compress di Browser & Server) --}}
                    <div
                        x-data="{
                            compressing: false,
                            async handleReviewPhoto(event) {
                                const rawFile = event.target.files[0];
                                if (!rawFile) return;
                                this.compressing = true;
                                const compressed = await window.warungCompressImage(rawFile, 1024, 0.75);
                                $wire.upload('reviewPhoto', compressed, () => {
                                    this.compressing = false;
                                }, () => {
                                    this.compressing = false;
                                });
                            }
                        }"
                        class="space-y-1.5"
                    >
                        <label class="block text-[11px] font-semibold text-base-content/75">
                            Tambah Foto Barang (Opsional · Otomatis dikompres)
                        </label>

                        <div class="flex items-center gap-2.5">
                            @if ($reviewPhoto)
                                <img src="{{ $reviewPhoto->temporaryUrl() }}" alt="Preview Ulasan" class="w-12 h-12 rounded-xl object-cover border border-base-300 shrink-0">
                            @elseif ($existingReviewPhotoPath && ! $removeExistingReviewPhoto)
                                <div class="relative shrink-0">
                                    <img src="/storage/{{ ltrim($existingReviewPhotoPath, '/') }}" alt="Foto Ulasan" class="w-12 h-12 rounded-xl object-cover border border-base-300">
                                    <button
                                        type="button"
                                        wire:click="$set('removeExistingReviewPhoto', true)"
                                        class="badge badge-error badge-xs absolute -top-1.5 -right-1.5 cursor-pointer"
                                        title="Hapus foto ulasan"
                                    >✕</button>
                                </div>
                            @endif

                            <input
                                type="file"
                                x-on:change="handleReviewPhoto($event)"
                                accept="image/*"
                                class="file-input file-input-bordered file-input-xs w-full bg-base-100 rounded-xl"
                            />
                        </div>

                        <p x-show="compressing" style="display: none;" class="text-[11px] text-info">Mengecilkan ukuran foto...</p>
                        @error('reviewPhoto') <p class="text-error text-xs">{{ $message }}</p> @enderror
                    </div>

                    <button
                        type="button"
                        wire:click="confirmReviewSubmit"
                        wire:loading.attr="disabled"
                        class="btn btn-primary btn-sm w-full rounded-xl font-bold"
                    >
                        {{ $editingReviewId ? 'Simpan Perubahan Ulasan' : 'Kirim Ulasan' }}
                    </button>
                </div>
            @else
                <div class="p-3 rounded-xl bg-base-200/50 text-xs space-y-2">
                    <p class="font-semibold text-base-content/80">Sudah membeli & mengambil produk ini?</p>
                    <p class="text-[11px] text-base-content/60">
                        Masukkan kode nota pesanan yang sudah selesai diambil untuk menulis ulasan:
                    </p>
                    <form wire:submit="checkOrderForReview" class="flex gap-2">
                        <input
                            type="text"
                            wire:model="verifyOrderCode"
                            placeholder="Contoh: WK-261213-XXXX"
                            class="input input-bordered input-xs flex-1 bg-base-100 rounded-lg h-8 uppercase"
                        />
                        <button type="submit" class="btn btn-xs btn-outline btn-primary h-8 rounded-lg font-bold">
                            Cek Nota
                        </button>
                    </form>
                    @error('verifyOrderCode') <p class="text-error text-[11px]">{{ $message }}</p> @enderror
                </div>
            @endif
        </div>
    </div>

    {{-- Sticky Bottom Action Bar (z-40 di Atas Bottom Nav agar Selalu Terlihat) --}}
    <div class="fixed bottom-[68px] inset-x-0 z-40 px-3 pointer-events-none">
        <div class="max-w-xl mx-auto bg-base-100/95 backdrop-blur border border-base-300 shadow-lg rounded-2xl p-2.5 pointer-events-auto">
            @if ($maxAvailable > 0)
                <div class="grid grid-cols-2 gap-2.5">
                    <button
                        type="button"
                        wire:click="addToCart"
                        wire:loading.attr="disabled"
                        wire:target="addToCart"
                        wire:offline.attr="disabled"
                        class="btn btn-outline btn-primary btn-sm h-11 rounded-xl font-bold flex items-center justify-center gap-1.5"
                    >
                        <span wire:loading wire:target="addToCart" class="loading loading-spinner loading-xs"></span>
                        <span>+ Keranjang</span>
                        @if ($totalCartItems > 0)
                            <span class="badge badge-primary badge-sm font-extrabold">
                                {{ $totalCartItems }}
                            </span>
                        @endif
                    </button>

                    <button
                        type="button"
                        wire:click="buyNow"
                        wire:loading.attr="disabled"
                        wire:target="buyNow"
                        wire:offline.attr="disabled"
                        class="btn btn-primary btn-sm h-11 rounded-xl font-bold"
                    >
                        <span wire:loading.remove wire:target="buyNow">Beli Langsung</span>
                        <span wire:loading wire:target="buyNow">Memproses...</span>
                    </button>
                </div>
            @else
                <button type="button" disabled class="btn btn-disabled btn-sm w-full h-11 rounded-xl font-bold">
                    Stok Habis
                </button>
            @endif
        </div>
    </div>

    {{-- Modal Konfirmasi Tengah Layar Sebelum Mengirim Ulasan --}}
    @if ($showReviewConfirmModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="bg-base-100 w-full max-w-sm rounded-2xl shadow-2xl p-5 space-y-3.5">
                <div class="text-center space-y-1">
                    <p class="text-2xl">⭐</p>
                    <h3 class="font-extrabold text-base">Konfirmasi Kirim Ulasan</h3>
                    <p class="text-xs text-base-content/70">Pastikan penilaian dan komentar Anda sudah sesuai sebelum diterbitkan.</p>
                </div>

                <div class="p-3 rounded-xl bg-base-200/70 space-y-1.5 text-xs">
                    <div class="flex justify-between">
                        <span class="text-base-content/60">Penilaian:</span>
                        <span class="font-bold text-warning">{{ str_repeat('★', $reviewRating) }} ({{ $reviewRating }}/5)</span>
                    </div>
                    @if (trim($reviewComment) !== '')
                        <p class="text-base-content/80 italic">"{{ $reviewComment }}"</p>
                    @endif
                    @if ($reviewPhoto || ($existingReviewPhotoPath && ! $removeExistingReviewPhoto))
                        <p class="text-success font-semibold">📷 Dilengkapi foto produk</p>
                    @endif
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button
                        type="button"
                        wire:click="$set('showReviewConfirmModal', false)"
                        class="btn btn-ghost btn-sm rounded-xl"
                    >
                        Periksa Lagi
                    </button>
                    <button
                        type="button"
                        wire:click="submitReview"
                        wire:loading.attr="disabled"
                        class="btn btn-primary btn-sm rounded-xl font-bold"
                    >
                        Ya, Kirim Ulasan
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Galeri Semua Ulasan & Foto Pembeli --}}
    @if ($showAllReviewsModal)
        <div class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/65 p-0 sm:p-4">
            <div class="bg-base-100 w-full max-w-lg rounded-t-3xl sm:rounded-2xl shadow-2xl max-h-[90vh] flex flex-col">
                <div class="px-5 py-3.5 border-b border-base-200 flex items-center justify-between shrink-0">
                    <div>
                        <h3 class="font-bold text-base">Semua Ulasan & Foto</h3>
                        <p class="text-xs text-base-content/60 truncate">{{ $product->name }}</p>
                    </div>
                    <button type="button" wire:click="$set('showAllReviewsModal', false)" class="btn btn-xs btn-circle btn-ghost">✕</button>
                </div>

                <div class="p-4 overflow-y-auto space-y-3.5 flex-1">
                    {{-- Ringkasan Skor & Distribusi Bintang --}}
                    <div class="p-3 rounded-2xl bg-base-200/60 flex items-center gap-4">
                        <div class="text-center shrink-0 px-2">
                            <p class="text-3xl font-extrabold text-base-content">
                                {{ number_format((float) $product->rating_avg, 1, ',', '.') }}
                            </p>
                            <p class="text-warning text-xs mt-0.5">★★★★★</p>
                            <p class="text-[11px] text-base-content/60 mt-0.5">{{ $product->reviews_count }} ulasan</p>
                        </div>

                        <div class="flex-1 space-y-1 text-[11px]">
                            @for ($s = 5; $s >= 1; $s--)
                                @php
                                    $cnt = $starBreakdown[$s] ?? 0;
                                    $pct = $product->reviews_count > 0 ? round(($cnt / $product->reviews_count) * 100) : 0;
                                @endphp
                                <div class="flex items-center gap-2">
                                    <span class="w-6 font-semibold">{{ $s }}★</span>
                                    <progress class="progress progress-warning h-1.5 flex-1" value="{{ $pct }}" max="100"></progress>
                                    <span class="w-6 text-right text-base-content/60">{{ $cnt }}</span>
                                </div>
                            @endfor
                        </div>
                    </div>

                    {{-- Filter Ulasan --}}
                    <div class="flex gap-1.5 overflow-x-auto pb-1 no-scrollbar">
                        @php
                            $revFilters = [
                                'all' => 'Semua',
                                'photo' => '📷 Dengan Foto',
                                '5' => '5 ★',
                                '4' => '4 ★',
                                '3' => '3 ★',
                                '2' => '2 ★',
                                '1' => '1 ★',
                            ];
                        @endphp
                        @foreach ($revFilters as $fKey => $fLabel)
                            <button
                                type="button"
                                wire:click="$set('reviewFilter', '{{ $fKey }}')"
                                class="btn btn-xs rounded-full shrink-0 {{ $reviewFilter === $fKey ? 'btn-primary font-bold' : 'bg-base-200 border-0' }}"
                            >
                                {{ $fLabel }}
                            </button>
                        @endforeach
                    </div>

                    {{-- Daftar Ulasan Terfilter --}}
                    <div class="divide-y divide-base-200">
                        @forelse ($allReviews as $rev)
                            <div wire:key="all-rev-{{ $rev->id }}" class="py-3 space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-bold text-xs">{{ $rev->reviewer_name }}</span>
                                        @if ($rev->is_verified_purchase)
                                            <span class="badge badge-xs badge-success badge-outline font-semibold">✓ Terverifikasi</span>
                                        @endif
                                    </div>
                                    <span class="text-[11px] text-base-content/50">{{ $rev->created_at->timezone('Asia/Jakarta')->format('d M Y') }}</span>
                                </div>

                                <div class="text-xs text-warning">
                                    {{ str_repeat('★', $rev->rating) }}<span class="text-base-300">{{ str_repeat('★', 5 - $rev->rating) }}</span>
                                </div>

                                @if ($rev->comment)
                                    <p class="text-xs text-base-content/85 leading-relaxed">{{ $rev->comment }}</p>
                                @endif

                                @if ($rev->image_path)
                                    <img
                                        src="/storage/{{ ltrim($rev->image_path, '/') }}"
                                        alt="Foto ulasan"
                                        wire:click="openLightbox('{{ $rev->image_path }}')"
                                        class="w-24 h-24 object-cover rounded-xl border border-base-300 cursor-pointer mt-1"
                                    >
                                @endif
                            </div>
                        @empty
                            <p class="text-xs text-base-content/60 text-center py-6">Tidak ada ulasan pada filter ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- Lightbox Pembesar Foto Ulasan --}}
    @if ($lightboxImageUrl)
        <div
            wire:click="$set('lightboxImageUrl', null)"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/85 p-4 cursor-pointer"
        >
            <div class="relative max-w-lg w-full">
                <button type="button" wire:click="$set('lightboxImageUrl', null)" class="btn btn-sm btn-circle btn-neutral absolute -top-3 -right-3">✕</button>
                <img src="{{ $lightboxImageUrl }}" alt="Foto Ulasan Penuh" class="w-full max-h-[80vh] object-contain rounded-2xl">
            </div>
        </div>
    @endif
</div>