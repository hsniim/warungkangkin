{{-- Pembesar foto layar penuh, satu untuk seluruh sistem. Buka dengan atribut data-zoom pada tombol berisi foto.
     Geser = pindah foto, cubit atau ketuk 2x = zoom (gestur ditangani photoStage di app.js). --}}
<template x-data x-if="$store.photo.list.length > 0">
    <div
        class="fixed inset-0 z-[70] touch-none select-none overflow-hidden bg-black text-white"
        role="dialog"
        aria-modal="true"
        x-bind:aria-label="$store.photo.title"
        x-data="photoStage"
        x-trap.noscroll="true"
        x-on:keydown.escape.window="$store.photo.close()"
        x-on:keydown.arrow-left.window="step(-1)"
        x-on:keydown.arrow-right.window="step(1)"
        data-modal
        data-photo-viewer
    >
        <div
            x-ref="stage"
            class="absolute inset-0 cursor-grab touch-none overflow-hidden active:cursor-grabbing"
            x-on:pointerdown="down($event)"
            x-on:pointermove="move($event)"
            x-on:pointerup="up($event)"
            x-on:pointercancel="up($event)"
        >
            {{-- Posisi awal dipasang saat elemen dibuat (dalam persen), sebelum gambar pertama kali digambar,
                 supaya membuka foto ke-2 dan seterusnya langsung tepat di fotonya tanpa melintas dari foto 1. --}}
            <div x-ref="track" x-init="$el.style.transform = 'translate3d(' + (-$store.photo.index * 100) + '%,0,0)'" class="flex size-full will-change-transform">
                <template x-for="(url, i) in $store.photo.list" x-bind:key="url">
                    <div class="relative size-full shrink-0 overflow-hidden" role="group" x-bind:aria-label="'Foto ' + (i + 1) + ' dari ' + $store.photo.list.length">
                        <img x-bind:src="url" x-bind:alt="$store.photo.title" draggable="false" class="absolute inset-0 size-full select-none object-contain will-change-transform [-webkit-user-drag:none]">
                    </div>
                </template>
            </div>
        </div>

        {{-- Panah pindah foto: hanya perangkat dengan mouse, tipis dan di tepi agar foto tetap bersih --}}
        <template x-if="$store.photo.list.length > 1">
            <div class="pointer-events-none absolute inset-0 z-10 hidden items-center justify-between px-4 [@media(hover:hover)]:flex">
                <button type="button" x-on:click="step(-1)" x-show="$store.photo.index > 0" style="display: none;" class="pointer-events-auto grid size-12 cursor-pointer place-items-center rounded-full bg-black/30 text-white/90 transition hover:bg-black/60 hover:text-white" aria-label="Foto sebelumnya">
                    <x-shop.icon name="chevron" class="size-6 rotate-180" />
                </button>
                <button type="button" x-on:click="step(1)" x-show="$store.photo.index < $store.photo.list.length - 1" style="display: none;" class="pointer-events-auto ml-auto grid size-12 cursor-pointer place-items-center rounded-full bg-black/30 text-white/90 transition hover:bg-black/60 hover:text-white" aria-label="Foto berikutnya">
                    <x-shop.icon name="chevron" class="size-6" />
                </button>
            </div>
        </template>

        {{-- Bilah atas: kembali, nama produk, nomor foto. Tidak menangkap sentuhan kecuali tombolnya --}}
        <header class="pointer-events-none absolute inset-x-0 top-0 z-10 flex items-center gap-1 bg-gradient-to-b from-black/70 via-black/30 to-transparent px-2 pb-8 pt-[max(0.5rem,env(safe-area-inset-top))]">
            <button type="button" x-on:click="$store.photo.close()" class="pointer-events-auto grid size-11 shrink-0 cursor-pointer place-items-center rounded-full active:bg-white/20" aria-label="Kembali">
                <x-shop.icon name="back" class="size-6" />
            </button>
            <h2 class="min-w-0 flex-1 truncate text-base font-bold" x-text="$store.photo.title"></h2>
            <span x-show="$store.photo.list.length > 1" style="display: none;" class="mr-2 rounded-full bg-white/20 px-2.5 py-1 text-xs font-semibold tabular-nums" x-text="($store.photo.index + 1) + '/' + $store.photo.list.length"></span>
        </header>
    </div>
</template>