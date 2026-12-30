<div class="pb-28">
    <x-shop.appbar :title="$product->name" :back="$backUrl" :smart-back="true" :wide="true">
        <x-shop.cart-button />
    </x-shop.appbar>

    <div class="mx-auto max-w-xl space-y-2 sm:space-y-3 sm:pt-3 lg:grid lg:max-w-5xl lg:grid-cols-[minmax(0,26rem)_minmax(0,1fr)] lg:items-start lg:gap-x-6 lg:gap-y-4 lg:space-y-0 lg:px-4 lg:pt-0 xl:max-w-7xl xl:grid-cols-[minmax(0,32rem)_minmax(0,1fr)]">
        {{-- 1. Foto, harga, nama, rating --}}
        <section class="overflow-hidden bg-base-100 sm:rounded-2xl lg:contents">
            @php
                // Foto digabung menurut varian (satuan) berurutan; tiap varian maksimal 3 foto.
                $slides = $product->gallerySlides();
                $galleryUrls = array_map(fn ($slide) => '/storage/' . ltrim($slide['path'], '/'), $slides);
                $photoTotal = count($slides);
                $slideLabels = array_column($slides, 'label');
                $variantCount = count(array_unique(array_filter(array_column($slides, 'unit_id'))));
                $firstSlideOfUnit = [];
                foreach ($slides as $slideIndex => $slide) {
                    if ($slide['unit_id'] !== null && ! isset($firstSlideOfUnit[$slide['unit_id']])) {
                        $firstSlideOfUnit[$slide['unit_id']] = $slideIndex;
                    }
                }
                $startSlide = $firstSlideOfUnit[$selectedUnitId] ?? 0;
            @endphp
            <div class="relative grid aspect-square max-h-[46svh] w-full place-items-center bg-base-200 lg:col-start-1 lg:row-span-3 lg:max-h-none lg:overflow-hidden lg:rounded-2xl">
                @if ($photoTotal > 1)
                    {{-- Geser untuk melihat foto lain. Penanda muncul hanya saat digeser, lalu hilang sendiri 2 detik setelah berhenti:
                         kiri bawah = nomor foto, kanan bawah = nama varian dari foto yang sedang terlihat. --}}
                    <div
                        wire:ignore
                        class="group absolute inset-0"
                        x-data="{
                            n: {{ $photoTotal }}, i: {{ $startSlide + 1 }}, show: false, quiet: true, timer: null, frame: null,
                            start: {{ $startSlide }},
                            labels: @js($slideLabels),
                            firstOf: @js((object) $firstSlideOfUnit),
                            get label() { return this.labels[this.i - 1] || ''; },
                            init() {
                                const el = this.$refs.track;
                                if (this.start > 0) {
                                    this.$nextTick(() => {
                                        el.scrollLeft = this.start * el.clientWidth;
                                        setTimeout(() => (this.quiet = false), 250);
                                    });
                                } else {
                                    this.quiet = false;
                                }
                            },
                            onScroll(el) {
                                if (this.quiet || this.frame) return;
                                this.frame = requestAnimationFrame(() => {
                                    this.frame = null;
                                    this.i = Math.min(this.n, Math.max(1, Math.round(el.scrollLeft / el.clientWidth) + 1));
                                    this.show = true;
                                    clearTimeout(this.timer);
                                    this.timer = setTimeout(() => (this.show = false), 2000);
                                });
                            },
                            go(el, step) { el.scrollBy({ left: step * el.clientWidth, behavior: 'smooth' }); },
                            jump(unitId) {
                                const index = this.firstOf[unitId];
                                if (index === undefined) return;
                                const el = this.$refs.track;
                                el.scrollTo({ left: index * el.clientWidth, behavior: 'smooth' });
                            },
                        }"
                        x-on:unit-picked.window="jump($event.detail.id)"
                    >
                        <div
                            x-ref="track"
                            x-on:scroll.passive="onScroll($el)"
                            x-on:keydown.arrow-left.prevent="go($el, -1)"
                            x-on:keydown.arrow-right.prevent="go($el, 1)"
                            tabindex="0"
                            role="group"
                            aria-roledescription="carousel"
                            aria-label="Foto {{ $product->name }}"
                            class="flex size-full snap-x snap-mandatory overflow-x-auto overscroll-x-contain [scrollbar-width:none] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent [&::-webkit-scrollbar]:hidden"
                        >
                            @foreach ($galleryUrls as $idx => $url)
                                <button
                                    type="button"
                                    data-zoom
                                    data-zoom-title="{{ $product->name }}"
                                    data-zoom-index="{{ $idx }}"
                                    data-zoom-gallery="{{ json_encode($galleryUrls) }}"
                                    class="size-full shrink-0 cursor-zoom-in snap-center snap-always"
                                    aria-label="Perbesar foto {{ $idx + 1 }} dari {{ $photoTotal }}{{ $slideLabels[$idx] !== '' ? ', ' . $slideLabels[$idx] : '' }}"
                                >
                                    <img
                                        src="{{ $url }}"
                                        alt="{{ $product->name }}{{ $slideLabels[$idx] !== '' ? ' ' . $slideLabels[$idx] : '' }}, foto {{ $idx + 1 }}"
                                        class="size-full object-contain"
                                        @if ($idx === $startSlide) fetchpriority="high" @else loading="lazy" decoding="async" @endif
                                        draggable="false"
                                    >
                                </button>
                            @endforeach
                        </div>

                        {{-- Tombol panah hanya untuk perangkat dengan mouse; di ponsel cukup digeser --}}
                        <button type="button" x-show="i > 1" x-on:click="go($refs.track, -1)" style="display: none;" class="absolute left-2 top-1/2 z-10 hidden size-9 -translate-y-1/2 place-items-center rounded-full bg-base-100/90 opacity-0 shadow-md transition-opacity group-hover:opacity-100 [@media(hover:hover)]:grid" aria-label="Foto sebelumnya">
                            <x-shop.icon name="chevron" class="size-5 rotate-180" />
                        </button>
                        <button type="button" x-show="i < n" x-on:click="go($refs.track, 1)" class="absolute right-2 top-1/2 z-10 hidden size-9 -translate-y-1/2 place-items-center rounded-full bg-base-100/90 opacity-0 shadow-md transition-opacity group-hover:opacity-100 [@media(hover:hover)]:grid" aria-label="Foto berikutnya">
                            <x-shop.icon name="chevron" class="size-5" />
                        </button>

                        <span
                            aria-hidden="true"
                            x-bind:class="show ? 'opacity-100' : 'opacity-0'"
                            class="pointer-events-none absolute bottom-3 left-3 z-10 rounded-full bg-neutral/75 px-2.5 py-1 text-xs font-semibold tabular-nums text-neutral-content opacity-0 transition-opacity duration-200"
                            x-text="i + '/' + n"
                        >{{ $startSlide + 1 }}/{{ $photoTotal }}</span>

                        @if ($variantCount > 1)
                            <span
                                aria-hidden="true"
                                x-bind:class="show ? 'opacity-100' : 'opacity-0'"
                                class="pointer-events-none absolute bottom-3 right-3 z-10 max-w-[55%] truncate rounded-full bg-neutral/75 px-2.5 py-1 text-xs font-semibold text-neutral-content opacity-0 transition-opacity duration-200"
                                x-text="label"
                            >{{ $slideLabels[$startSlide] }}</span>
                        @endif
                    </div>
                @elseif ($photoTotal === 1)
                    <button type="button" data-zoom data-zoom-title="{{ $product->name }}" class="absolute inset-0 cursor-zoom-in" aria-label="Perbesar foto {{ $product->name }}">
                        <img src="{{ $galleryUrls[0] }}" alt="{{ $product->name }}" class="size-full object-contain" fetchpriority="high">
                    </button>
                @else
                    <span class="select-none text-8xl">{{ $product->category->icon ?? '📦' }}</span>
                @endif
            </div>

            <div class="px-4 py-4 lg:col-start-2 lg:rounded-2xl lg:bg-base-100 lg:p-5">
                @if ($selectedUnit)
                    <p class="flex items-baseline gap-1.5">
                        <span class="text-2xl font-extrabold tracking-tight lg:text-3xl">Rp{{ number_format($selectedUnit->price, 0, ',', '.') }}</span>
                        <span class="text-sm text-base-content/55">per {{ $selectedUnit->unit_name }}</span>
                    </p>
                @endif

                <h2 class="mt-1.5 text-[15px] font-medium leading-snug lg:text-xl lg:font-bold">{{ $product->name }}</h2>

                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs">
                    <a href="#ulasan" class="inline-flex h-7 items-center gap-1 rounded-lg border border-base-300 px-2 font-semibold">
                        <x-shop.icon name="star" :filled="true" class="size-3.5 text-warning" />
                        @if ($product->reviews_count > 0)
                            {{ number_format((float) $product->rating_avg, 1, ',', '.') }}
                            <span class="font-normal text-base-content/55">({{ $product->reviews_count }})</span>
                        @else
                            Belum ada ulasan
                        @endif
                    </a>
                    <span class="inline-flex h-7 items-center rounded-lg border border-base-300 px-2">
                        Terjual {{ number_format((int) $product->sold_count, 0, ',', '.') }}
                    </span>
                    @if ($product->stock_qty > 0)
                        <span class="inline-flex h-7 items-center rounded-lg bg-accent/10 px-2 font-semibold text-primary">Stok {{ $product->formatted_stock }}</span>
                    @else
                        <span class="inline-flex h-7 items-center rounded-lg bg-error/10 px-2 font-semibold text-error">Stok habis</span>
                    @endif
                </div>
            </div>
        </section>

        {{-- 2. Pilih kemasan & jumlah --}}
        <section class="shop-block lg:col-start-2">
            <h3 class="shop-title">Pilih kemasan</h3>

            <div class="mt-3 flex flex-wrap gap-2">
                @foreach ($product->units as $unit)
                    @php
                        $unitAvail = $unit->conversion_qty > 0 ? (int) floor($product->stock_qty / $unit->conversion_qty) : 0;
                        $isSelected = $selectedUnitId === $unit->id;
                    @endphp
                    <button
                        type="button"
                        wire:key="unit-{{ $unit->id }}"
                        wire:click="selectUnit({{ $unit->id }})"
                        x-on:click="$dispatch('unit-picked', { id: {{ $unit->id }} })"
                        @disabled($unitAvail <= 0)
                        aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                        class="min-h-12 cursor-pointer rounded-xl border px-3.5 py-2 text-left transition disabled:cursor-not-allowed disabled:border-dashed disabled:opacity-45 {{ $isSelected ? 'border-accent bg-accent/8 ring-1 ring-accent' : 'border-base-300' }}"
                    >
                        <span class="block text-[13px] font-bold {{ $isSelected ? 'text-primary' : '' }}">{{ $unit->unit_name }}</span>
                        <span class="block text-xs text-base-content/60">{{ $unitAvail > 0 ? 'Rp' . number_format($unit->price, 0, ',', '.') : 'Habis' }}</span>
                    </button>
                @endforeach
            </div>

            @php
                $saving = app(\App\Services\ProductSavingsService::class)->bestFor($product->units);
            @endphp
            @if ($saving)
                <p class="mt-3 rounded-xl bg-accent/10 px-3 py-2 text-[13px] font-semibold text-primary">
                    @if ($saving['saving'])
                        {{ $saving['unit']->unit_name }} Rp{{ number_format($saving['unit']->price, 0, ',', '.') }}: hemat Rp{{ number_format($saving['saving'], 0, ',', '.') }} dibanding {{ $saving['multiple'] }}× {{ $saving['retail']->unit_name }}
                    @else
                        {{ $saving['unit']->unit_name }} lebih hemat sekitar {{ $saving['percent'] }}% per satuan dibanding {{ $saving['retail']->unit_name }}
                    @endif
                </p>
            @endif

            @if ($maxAvailable > 0)
                <div class="mt-4 flex items-center justify-between gap-3 border-t border-base-300 pt-4">
                    <div>
                        <p class="text-[13px] font-bold">Jumlah</p>
                        <p class="text-xs text-base-content/55">Tersisa {{ $maxAvailable }} kemasan</p>
                    </div>

                    <div class="flex items-center gap-1">
                        <button type="button" wire:click="decrementQty" @disabled($qty <= 1) class="grid size-10 cursor-pointer place-items-center rounded-full border border-base-300 active:bg-base-200 disabled:opacity-35" aria-label="Kurangi jumlah">
                            <x-shop.icon name="minus" class="size-4" />
                        </button>
                        <span class="w-10 select-none text-center text-base font-extrabold tabular-nums">{{ $qty }}</span>
                        <button type="button" wire:click="incrementQty" @disabled($qty >= $maxAvailable) class="grid size-10 cursor-pointer place-items-center rounded-full border border-primary text-primary active:bg-accent/10 disabled:border-base-300 disabled:text-base-content disabled:opacity-35" aria-label="Tambah jumlah">
                            <x-shop.icon name="plus" class="size-4" />
                        </button>
                    </div>
                </div>
            @endif
        </section>

        {{-- 3. Detail produk --}}
        <section class="shop-block lg:col-start-2">
            <h3 class="shop-title">Detail produk</h3>

            <dl class="mt-2 divide-y divide-base-300 text-[13px]">
                @foreach (['Kategori' => $product->category->name, 'Satuan dasar' => ucfirst($product->base_unit), 'Layanan' => 'Pesan online, ambil di warung'] as $label => $value)
                    <div class="flex justify-between gap-4 py-2.5">
                        <dt class="text-base-content/55">{{ $label }}</dt>
                        <dd class="text-right font-semibold">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>

            @if ($product->description)
                <p class="mt-2 whitespace-pre-line text-[13px] leading-relaxed text-base-content/80">{{ $product->description }}</p>
            @endif
        </section>

        {{-- 4. Ulasan pembeli --}}
        <section id="ulasan" class="shop-block scroll-mt-20 lg:col-span-2">
            <div class="flex items-center justify-between gap-2">
                <h3 class="shop-title">Ulasan pembeli</h3>
                @if ($product->reviews_count > 0)
                    <button type="button" wire:click="openAllReviews('all')" class="cursor-pointer py-1 text-[13px] font-bold text-primary">Lihat semua</button>
                @endif
            </div>

            @if ($product->reviews_count > 0)
                <div class="mt-2 flex items-center gap-2">
                    <x-shop.icon name="star" :filled="true" class="size-7 text-warning" />
                    <span class="text-3xl font-extrabold">{{ number_format((float) $product->rating_avg, 1, ',', '.') }}</span>
                    <span class="text-xs leading-tight text-base-content/55">dari 5<br>{{ $product->reviews_count }} ulasan</span>
                </div>
            @else
                <p class="mt-2 text-[13px] text-base-content/60">Belum ada ulasan untuk produk ini.</p>
            @endif

            @if ($highlightReviews->isNotEmpty())
                <div class="mt-2 divide-y divide-base-300">
                    @foreach ($highlightReviews as $rev)
                        <article wire:key="hl-rev-{{ $rev->id }}" class="space-y-2 py-3.5">
                            <div class="flex items-center gap-2">
                                <span class="grid size-8 place-items-center rounded-full bg-accent/12 text-xs font-extrabold text-primary">{{ mb_strtoupper(mb_substr($rev->reviewer_name, 0, 1)) }}</span>
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-[13px] font-bold">{{ $rev->reviewer_name }}</p>
                                    <p class="text-[11px] text-base-content/50">{{ $rev->is_verified_purchase ? 'Pembeli terverifikasi, ' : '' }}{{ $rev->created_at->locale('id')->diffForHumans() }}</p>
                                </div>
                            </div>
                            <p class="text-sm leading-none tracking-wide text-warning" aria-label="{{ $rev->rating }} dari 5 bintang">{{ str_repeat('★', $rev->rating) }}<span class="text-base-300">{{ str_repeat('★', 5 - $rev->rating) }}</span></p>
                            @if ($rev->comment)
                                <p class="text-[13px] leading-relaxed">{{ $rev->comment }}</p>
                            @endif
                            @if ($rev->image_path)
                                <button type="button" data-zoom data-zoom-title="Foto dari {{ $rev->reviewer_name }}" class="cursor-zoom-in" aria-label="Perbesar foto ulasan">
                                    <img src="/storage/{{ ltrim($rev->image_path, '/') }}" alt="Foto ulasan {{ $rev->reviewer_name }}" loading="lazy" class="size-20 rounded-xl object-cover">
                                </button>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif

            {{-- Form ulasan (pembeli dengan pesanan selesai) --}}
            <div class="mt-2 border-t border-base-300 pt-4">
                @if ($eligibleOrderId)
                    <div class="space-y-3">
                        <div>
                            <p class="text-sm font-extrabold">{{ $editingReviewId ? 'Ubah ulasan Anda' : 'Bagaimana barang ini?' }}</p>
                            <p class="text-xs text-base-content/55">Nota {{ $eligibleOrderCode }}</p>
                        </div>

                        <div class="flex items-center">
                            @for ($star = 1; $star <= 5; $star++)
                                <button type="button" wire:click="$set('reviewRating', {{ $star }})" class="grid size-11 cursor-pointer place-items-center" aria-label="{{ $star }} bintang">
                                    <x-shop.icon name="star" :filled="true" class="size-8 {{ $star <= $reviewRating ? 'text-warning' : 'text-base-300' }}" />
                                </button>
                            @endfor
                        </div>

                        <div>
                            <textarea wire:model="reviewComment" rows="3" maxlength="500" placeholder="Ceritakan kualitas barang atau pelayanan (opsional)" class="shop-input !h-auto py-3"></textarea>
                            @error('reviewComment') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                        </div>

                        <div
                            x-data="{
                                compressing: false,
                                async handleReviewPhoto(event) {
                                    const rawFile = event.target.files[0];
                                    event.target.value = '';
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
                        >
                            <div class="flex items-center gap-2.5">
                                @if ($reviewPhoto)
                                    <div class="relative" wire:key="review-photo-new">
                                        <button type="button" data-zoom data-zoom-title="Foto ulasan Anda" class="block cursor-zoom-in" aria-label="Perbesar foto">
                                            <img src="{{ $reviewPhoto->temporaryUrl() }}" alt="Pratinjau foto ulasan" class="size-16 rounded-xl object-cover">
                                        </button>
                                        <button type="button" wire:click="$set('reviewPhoto', null)" class="absolute -right-2 -top-2 grid size-7 cursor-pointer place-items-center rounded-full bg-neutral text-neutral-content" aria-label="Hapus foto ulasan">
                                            <x-shop.icon name="x" class="size-3.5" />
                                        </button>
                                    </div>
                                @elseif ($existingReviewPhotoPath && ! $removeExistingReviewPhoto)
                                    <div class="relative" wire:key="review-photo-saved">
                                        <button type="button" data-zoom data-zoom-title="Foto ulasan Anda" class="block cursor-zoom-in" aria-label="Perbesar foto">
                                            <img src="/storage/{{ ltrim($existingReviewPhotoPath, '/') }}" alt="Foto ulasan" class="size-16 rounded-xl object-cover">
                                        </button>
                                        <button type="button" wire:click="$set('removeExistingReviewPhoto', true)" class="absolute -right-2 -top-2 grid size-7 cursor-pointer place-items-center rounded-full bg-neutral text-neutral-content" aria-label="Hapus foto ulasan">
                                            <x-shop.icon name="x" class="size-3.5" />
                                        </button>
                                    </div>
                                @endif

                                <label class="flex size-16 cursor-pointer flex-col items-center justify-center gap-0.5 rounded-xl border border-dashed border-base-content/30 text-[10px] font-semibold text-base-content/60">
                                    <x-shop.icon name="camera" x-show="! compressing" />
                                    <span x-cloak x-show="compressing" class="loading loading-spinner loading-sm"></span>
                                    <span x-text="compressing ? 'Memproses' : 'Foto'">Foto</span>
                                    <input type="file" x-on:change="handleReviewPhoto($event)" accept="image/*" class="sr-only">
                                </label>
                            </div>
                            @error('reviewPhoto') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                        </div>

                        <button type="button" wire:click="confirmReviewSubmit" wire:loading.attr="disabled" class="shop-btn shop-btn-primary w-full">
                            {{ $editingReviewId ? 'Simpan perubahan' : 'Kirim ulasan' }}
                        </button>
                    </div>
                @else
                    <details class="group" @if($errors->has('verifyOrderCode')) open @endif wire:ignore.self>
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 text-[13px] font-semibold">
                            Sudah pernah membeli? Tulis ulasan
                            <x-shop.icon name="chevron" class="size-4 transition group-open:rotate-90" />
                        </summary>
                        <p class="mt-2 text-xs text-base-content/60">Masukkan kode nota dari pesanan yang sudah selesai diambil.</p>
                        <form wire:submit="checkOrderForReview" novalidate class="mt-2 flex gap-2">
                            <input type="text" wire:model="verifyOrderCode" placeholder="WK-261213-XXXX" autocapitalize="characters" class="shop-input min-w-0 flex-1 uppercase" aria-label="Kode nota">
                            <button type="submit" class="shop-btn shop-btn-outline">Cek</button>
                        </form>
                        @error('verifyOrderCode') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                    </details>
                @endif
            </div>
        </section>
    </div>

    {{-- Bar aksi menempel di bawah --}}
    <div class="shop-bottombar">
        <div class="mx-auto flex max-w-xl gap-2.5 lg:max-w-xl">
            @php
                $store = \App\Models\StoreSetting::current();
                $wa = preg_replace('/^0/', '62', preg_replace('/\D+/', '', $store->whatsapp_number));
                $waText = urlencode("Halo {$store->store_name}, saya ingin bertanya tentang {$product->name}.");
            @endphp
            <a href="https://wa.me/{{ $wa }}?text={{ $waText }}" target="_blank" rel="noopener" class="shop-btn shop-btn-quiet w-12 shrink-0 !px-0" aria-label="Tanya warung lewat WhatsApp">
                <x-shop.icon name="chat" />
            </a>

            @if ($maxAvailable > 0)
                <button type="button" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart" wire:offline.attr="disabled" class="shop-btn shop-btn-outline flex-1 !px-2">
                    <span wire:loading wire:target="addToCart" class="loading loading-spinner loading-xs"></span>
                    <x-shop.icon name="plus" class="size-4" wire:loading.remove wire:target="addToCart" />
                    Keranjang
                </button>
                <button type="button" wire:click="buyNow" wire:loading.attr="disabled" wire:target="buyNow" wire:offline.attr="disabled" class="shop-btn shop-btn-primary flex-1 !px-2">
                    <span wire:loading wire:target="buyNow" class="loading loading-spinner loading-xs"></span>
                    Beli langsung
                </button>
            @else
                <button type="button" disabled class="shop-btn flex-1 bg-base-200">Stok habis</button>
            @endif
        </div>
    </div>

    {{-- Konfirmasi sebelum mengirim ulasan --}}
    @if ($showReviewConfirmModal)
        <div class="sheet" role="dialog" aria-modal="true" x-data x-trap.noscroll="true" data-modal>
            <div class="sheet-backdrop" wire:click="$set('showReviewConfirmModal', false)"></div>
            <div class="sheet-panel">
                <div class="sheet-handle"></div>
                <div class="sheet-head">
                    <h3 class="sheet-title min-w-0 flex-1">Kirim ulasan ini?</h3>
                    <button type="button" wire:click="$set('showReviewConfirmModal', false)" class="shop-iconbtn" aria-label="Tutup">
                        <x-shop.icon name="x" />
                    </button>
                </div>
                <div class="sheet-body">
                    <div class="space-y-1.5 rounded-xl bg-base-200 p-3 text-[13px]">
                        <p class="text-base text-warning">{{ str_repeat('★', $reviewRating) }}<span class="text-base-300">{{ str_repeat('★', 5 - $reviewRating) }}</span></p>
                        @if (trim($reviewComment) !== '')
                            <p class="break-words">{{ $reviewComment }}</p>
                        @endif
                        @if ($reviewPhoto || ($existingReviewPhotoPath && ! $removeExistingReviewPhoto))
                            <p class="text-xs font-semibold text-primary">Dilengkapi foto</p>
                        @endif
                    </div>
                </div>
                <div class="sheet-foot">
                    <button type="button" wire:click="$set('showReviewConfirmModal', false)" class="shop-btn shop-btn-quiet">Periksa lagi</button>
                    <button type="button" wire:click="submitReview" wire:loading.attr="disabled" class="shop-btn shop-btn-primary">Kirim ulasan</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Semua ulasan --}}
    @if ($showAllReviewsModal)
        <div class="sheet" role="dialog" aria-modal="true" x-data x-trap.noscroll="true" data-modal>
            <div class="sheet-backdrop" wire:click="$set('showAllReviewsModal', false)"></div>
            <div class="sheet-panel !max-w-lg">
                <div class="sheet-handle"></div>
                <div class="sheet-head">
                    <h3 class="sheet-title min-w-0 flex-1">Semua ulasan</h3>
                    <button type="button" wire:click="$set('showAllReviewsModal', false)" class="shop-iconbtn" aria-label="Tutup">
                        <x-shop.icon name="x" />
                    </button>
                </div>

                <div class="sheet-body">
                    <div class="flex items-center gap-5">
                        <div class="text-center">
                            <p class="text-4xl font-extrabold">{{ number_format((float) $product->rating_avg, 1, ',', '.') }}</p>
                            <p class="text-xs text-base-content/55">{{ $product->reviews_count }} ulasan</p>
                        </div>
                        <div class="flex-1 space-y-1 text-[11px]">
                            @for ($s = 5; $s >= 1; $s--)
                                @php
                                    $cnt = $starBreakdown[$s] ?? 0;
                                    $pct = $product->reviews_count > 0 ? round(($cnt / $product->reviews_count) * 100) : 0;
                                @endphp
                                <div class="flex items-center gap-2">
                                    <span class="w-6 font-semibold">{{ $s }}★</span>
                                    <span class="h-1.5 flex-1 overflow-hidden rounded-full bg-base-300"><span class="block h-full bg-warning" style="width: {{ $pct }}%"></span></span>
                                    <span class="w-6 text-right text-base-content/55">{{ $cnt }}</span>
                                </div>
                            @endfor
                        </div>
                    </div>

                    @php
                        $reviewFilterLabels = ['all' => 'Semua', 'photo' => 'Dengan foto', '5' => '5 ★', '4' => '4 ★', '3' => '3 ★', '2' => '2 ★', '1' => '1 ★'];
                        $reviewOptions = collect($reviewFilterLabels)->map(fn ($label, $key) => [
                            'label' => $label,
                            'click' => "\$wire.\$set('reviewFilter', '" . $key . "')",
                            'active' => (string) $reviewFilter === (string) $key,
                            'default' => (string) $key === 'all',
                        ])->values();
                    @endphp
                    <div class="mt-4">
                        <x-shop.dropdown label="Ulasan" title="Tampilkan ulasan" :options="$reviewOptions" />
                    </div>

                    <div class="mt-2 divide-y divide-base-300">
                        @forelse ($allReviews as $rev)
                            <article wire:key="all-rev-{{ $rev->id }}" class="space-y-1.5 py-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="truncate text-[13px] font-bold">{{ $rev->reviewer_name }}</p>
                                    <p class="shrink-0 text-[11px] text-base-content/50">{{ $rev->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y') }}</p>
                                </div>
                                <p class="text-sm leading-none text-warning">{{ str_repeat('★', $rev->rating) }}<span class="text-base-300">{{ str_repeat('★', 5 - $rev->rating) }}</span></p>
                                @if ($rev->comment)
                                    <p class="text-[13px] leading-relaxed">{{ $rev->comment }}</p>
                                @endif
                                @if ($rev->image_path)
                                    <button type="button" data-zoom data-zoom-title="Foto dari {{ $rev->reviewer_name }}" class="cursor-zoom-in" aria-label="Perbesar foto ulasan">
                                        <img src="/storage/{{ ltrim($rev->image_path, '/') }}" alt="Foto ulasan" loading="lazy" class="size-24 rounded-xl object-cover">
                                    </button>
                                @endif
                            </article>
                        @empty
                            <p class="py-8 text-center text-sm text-base-content/55">Tidak ada ulasan pada filter ini.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>