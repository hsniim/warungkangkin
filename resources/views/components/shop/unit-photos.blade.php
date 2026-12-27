{{-- Foto satu varian/satuan jual di form produk admin: maksimal 3, dikompres di perangkat lalu diubah ke WebP di server.
     Mengunggah lewat properti `photo` milik komponen, lalu addUnitPhoto(index) memindahkannya ke satuan ini. --}}
@props(['index', 'images' => [], 'newPhotos' => [], 'max' => 3])

@php
    $count = count($images) + count($newPhotos);
@endphp

<div
    x-data="{
        busy: false,
        async pick(event) {
            const files = [...event.target.files];
            event.target.value = '';
            if (!files.length) return;
            this.busy = true;
            for (const raw of files) {
                const compressed = await window.warungCompressImage(raw, 1024, 0.8);
                await new Promise((done) => $wire.upload('photo', compressed, done, done));
                await $wire.addUnitPhoto({{ $index }});
            }
            this.busy = false;
        },
    }"
>
    <div class="flex items-baseline justify-between gap-2">
        <span class="shop-label">Foto satuan ini (maks. {{ $max }})</span>
        <span class="text-xs font-semibold text-base-content/55">{{ $count }}/{{ $max }}</span>
    </div>

    <div class="mt-1 grid grid-cols-3 gap-2">
        @foreach ($images as $i => $path)
            <div class="relative aspect-square" wire:key="unit-{{ $index }}-saved-{{ $path }}">
                <button type="button" data-zoom data-zoom-title="Foto satuan {{ $index + 1 }}" class="block size-full cursor-zoom-in" aria-label="Perbesar foto {{ $i + 1 }}">
                    <img src="{{ asset('storage/' . $path) }}" alt="Foto satuan {{ $index + 1 }}, nomor {{ $i + 1 }}" class="size-full rounded-xl border border-base-300 bg-base-100 object-cover">
                </button>
                <button type="button" wire:click="removeUnitSavedPhoto({{ $index }}, {{ $i }})" class="absolute -right-2 -top-2 grid size-7 cursor-pointer place-items-center rounded-full bg-neutral text-neutral-content" aria-label="Hapus foto {{ $i + 1 }}">
                    <x-shop.icon name="x" class="size-3.5" />
                </button>
            </div>
        @endforeach

        @foreach ($newPhotos as $j => $newPhoto)
            <div class="relative aspect-square" wire:key="unit-{{ $index }}-new-{{ $j }}-{{ $newPhoto->getFilename() }}">
                <button type="button" data-zoom data-zoom-title="Foto baru" class="block size-full cursor-zoom-in" aria-label="Perbesar foto baru {{ $j + 1 }}">
                    <img src="{{ $newPhoto->temporaryUrl() }}" alt="Foto baru {{ $j + 1 }}" class="size-full rounded-xl border border-base-300 bg-base-100 object-cover">
                </button>
                <button type="button" wire:click="removeUnitNewPhoto({{ $index }}, {{ $j }})" class="absolute -right-2 -top-2 grid size-7 cursor-pointer place-items-center rounded-full bg-neutral text-neutral-content" aria-label="Hapus foto baru {{ $j + 1 }}">
                    <x-shop.icon name="x" class="size-3.5" />
                </button>
            </div>
        @endforeach

        @if ($count < $max)
            <label class="flex aspect-square cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border border-dashed border-base-300 bg-base-100 text-xs font-semibold text-base-content/70 has-focus-visible:outline-2 has-focus-visible:outline-accent">
                <x-shop.icon name="camera" />
                <span>{{ $count === 0 ? 'Pilih foto' : 'Tambah foto' }}</span>
                <input type="file" x-on:change="pick($event)" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
            </label>
        @endif
    </div>

    <p x-show="busy" style="display: none;" class="mt-1.5 text-[11px] text-info">Mengoptimalkan dan mengunggah foto...</p>
    @error("units.{$index}.photos") <p class="shop-error" data-error>{{ $message }}</p> @enderror
</div>