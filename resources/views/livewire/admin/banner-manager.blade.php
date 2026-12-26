<div class="space-y-3 lg:max-w-4xl">
    @php
        $statusLabel = [
            'live' => ['Tayang', 'bg-accent/12 text-primary'],
            'scheduled' => ['Dijadwalkan', 'bg-info/15 text-info'],
            'ended' => ['Berakhir', 'bg-base-200 text-base-content/60'],
            'inactive' => ['Nonaktif', 'bg-base-200 text-base-content/60'],
        ];
    @endphp

    <div class="admin-toolbar flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-sm font-extrabold">Banner Beranda</p>
            <p class="text-xs text-base-content/55">{{ $banners->count() }} dari {{ $max }} banner</p>
        </div>
        <button type="button" wire:click="openCreate" @disabled($banners->count() >= $max) class="shop-btn shop-btn-primary shop-btn-sm disabled:opacity-50">
            <x-shop.icon name="plus" class="size-4" /> Tambah banner
        </button>
    </div>

    <div class="flex items-start gap-2.5 rounded-2xl border border-base-300 bg-base-100 px-3.5 py-3 text-xs leading-relaxed text-base-content/65">
        <x-shop.icon name="image" class="mt-0.5 size-4 shrink-0 text-primary" />
        <p>Ukuran gambar 1600 × 667 piksel (rasio 12:5), JPG, PNG, atau WebP. Taruh teks dan logo penting di bagian tengah. Banner tampil bergulir sesuai urutan di bawah.</p>
    </div>

    @forelse ($banners as $banner)
        @php
            $status = $banner->statusOn($today);
        @endphp
        <article wire:key="banner-{{ $banner->id }}" class="shop-card space-y-3">
            <div class="aspect-[12/5] overflow-hidden rounded-xl bg-base-200">
                <img src="/storage/{{ ltrim($banner->image_path, '/') }}" alt="{{ $banner->alt }}" class="size-full object-cover" loading="lazy" decoding="async">
            </div>

            <div class="flex items-center gap-2">
                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $statusLabel[$status][1] }}">{{ $statusLabel[$status][0] }}</span>
                <p class="min-w-0 flex-1 truncate text-sm font-semibold">{{ $banner->alt }}</p>
            </div>

            <dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-xs">
                @if ($banner->href)
                    <dt class="text-base-content/50">Tautan</dt>
                    <dd class="truncate font-medium">{{ $banner->href }}</dd>
                @endif
                <dt class="text-base-content/50">Jadwal</dt>
                <dd class="font-medium">
                    @if ($banner->starts_on || $banner->ends_on)
                        {{ $banner->starts_on?->translatedFormat('j M Y') ?? 'Sekarang' }} – {{ $banner->ends_on?->translatedFormat('j M Y') ?? 'tanpa batas' }}
                    @else
                        Tanpa batas waktu
                    @endif
                </dd>
            </dl>

            <div class="flex items-center justify-between gap-2 border-t border-base-300 pt-1">
                <label class="flex min-h-11 cursor-pointer items-center gap-2.5 text-[13px] font-semibold">
                    <input type="checkbox" wire:click="toggleActive({{ $banner->id }})" @checked($banner->is_active) class="toggle toggle-primary toggle-sm" aria-label="Tampilkan banner {{ $banner->alt }}">
                    Tampilkan
                </label>

                <div class="flex items-center" role="group" aria-label="Urutan banner">
                    <button type="button" wire:click="move({{ $banner->id }}, -1)" @disabled($loop->first) class="shop-iconbtn disabled:opacity-30" aria-label="Geser ke depan">
                        <x-shop.icon name="chevron" class="size-4 -rotate-90" />
                    </button>
                    <button type="button" wire:click="move({{ $banner->id }}, 1)" @disabled($loop->last) class="shop-iconbtn disabled:opacity-30" aria-label="Geser ke belakang">
                        <x-shop.icon name="chevron" class="size-4 rotate-90" />
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <button type="button" wire:click="openEdit({{ $banner->id }})" class="shop-btn shop-btn-outline">
                    <x-shop.icon name="edit" class="size-4" /> Ubah
                </button>
                <button
                    type="button"
                    x-on:click="$store.dialog.ask({ title: 'Hapus banner?', text: @js('Banner "' . $banner->alt . '" dihapus dari Beranda dan tidak bisa dikembalikan.'), ok: 'Hapus', cancel: 'Batal', danger: true, action: () => $wire.delete({{ $banner->id }}) })"
                    class="shop-btn shop-btn-outline !border-error/40 !text-error"
                    aria-label="Hapus banner {{ $banner->alt }}"
                >
                    <x-shop.icon name="trash" class="size-4" /> Hapus
                </button>
            </div>
        </article>
    @empty
        <div class="shop-card py-10 text-center">
            <p class="text-sm font-bold">Belum ada banner</p>
            <p class="mt-1 text-xs text-base-content/55">Tambahkan banner promo agar tampil bergulir di Beranda.</p>
        </div>
    @endforelse

    @if ($showForm)
        <x-admin.modal :title="$editingId ? 'Ubah banner' : 'Tambah banner'" close="closeForm">
            <form
                id="banner-form"
                wire:submit="save"
                novalidate
                class="space-y-4"
                x-data="{
                    compressing: false,
                    async pick(event) {
                        const raw = event.target.files[0];
                        event.target.value = '';
                        if (!raw) return;
                        this.compressing = true;
                        const done = () => { this.compressing = false; };
                        const file = await window.warungCompressImage(raw, 1600, 0.85);
                        $wire.upload('image', file, done, done);
                    },
                }"
            >
                <div class="space-y-2">
                    <span class="shop-label">Gambar banner</span>
                    @if ($image || $editing)
                        <div class="aspect-[12/5] overflow-hidden rounded-xl bg-base-200">
                            <img src="{{ $image ? $image->temporaryUrl() : '/storage/' . ltrim($editing->image_path, '/') }}" alt="Pratinjau banner" class="size-full object-cover">
                        </div>
                    @endif
                    <label class="shop-btn shop-btn-outline w-full has-focus-visible:outline-2 has-focus-visible:outline-accent">
                        <x-shop.icon name="camera" class="size-4" /> {{ $image || $editing ? 'Ganti gambar' : 'Pilih gambar' }}
                        <input type="file" x-on:change="pick($event)" accept="image/*" class="sr-only">
                    </label>
                    <p x-cloak x-show="compressing" class="text-xs text-info">Mengoptimalkan gambar...</p>
                    @error('image') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="banner_alt" class="shop-label">Deskripsi singkat</label>
                    <input id="banner_alt" type="text" wire:model="alt" maxlength="120" placeholder="Mis. Diskon beras akhir tahun" class="shop-input">
                    @error('alt') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="banner_href" class="shop-label">Tautan saat diketuk <span class="font-normal text-base-content/50">(opsional)</span></label>
                    <input id="banner_href" type="text" wire:model="href" placeholder="/produk?urut=terlaris" class="shop-input">
                    <p class="mt-1 text-xs text-base-content/55">Contoh: /produk?hemat=1 atau /produk?urut=terlaris</p>
                    @error('href') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="banner_start" class="shop-label">Mulai tayang</label>
                        <input id="banner_start" type="date" wire:model="starts_on" class="shop-input">
                        @error('starts_on') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="banner_end" class="shop-label">Berakhir</label>
                        <input id="banner_end" type="date" wire:model="ends_on" class="shop-input">
                        @error('ends_on') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="-mt-2 text-xs text-base-content/55">Kosongkan tanggal bila banner tayang terus.</p>
            </form>

            <x-slot:footer>
                <button type="button" wire:click="closeForm" class="shop-btn shop-btn-quiet flex-1">Batal</button>
                <button type="submit" form="banner-form" wire:loading.attr="disabled" class="shop-btn shop-btn-primary flex-1">Simpan banner</button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>