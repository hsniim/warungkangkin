{{-- Pembesar foto, satu untuk seluruh sistem. Buka dengan atribut data-zoom pada tombol berisi foto --}}
<template x-data x-if="$store.photo.src">
    <div
        class="sheet !z-[66]"
        role="dialog"
        aria-modal="true"
        x-bind:aria-label="$store.photo.title"
        x-data="{ zoom: false }"
        x-trap.noscroll="true"
        x-on:keydown.escape.window="$store.photo.close()"
        data-modal
        data-photo-viewer
    >
        <div class="sheet-backdrop" x-on:click="$store.photo.close()"></div>

        <div class="sheet-panel !max-h-[94dvh] !max-w-2xl">
            <div class="sheet-handle"></div>
            <div class="sheet-head">
                <h2 class="sheet-title min-w-0 flex-1" x-text="$store.photo.title"></h2>
                <button type="button" x-on:click="$store.photo.close()" class="shop-iconbtn" aria-label="Tutup foto">
                    <x-shop.icon name="x" />
                </button>
            </div>

            <div class="sheet-body">
                <div class="max-h-[68dvh] overflow-auto overscroll-contain rounded-xl bg-base-200">
                    <img
                        x-bind:src="$store.photo.src"
                        x-bind:alt="$store.photo.title"
                        x-on:click="zoom = ! zoom; $nextTick(() => { const box = $el.parentElement; box.scrollTo((box.scrollWidth - box.clientWidth) / 2, (box.scrollHeight - box.clientHeight) / 2) })"
                        x-bind:class="zoom ? 'w-[220%] max-w-none cursor-zoom-out' : 'max-h-[68dvh] w-full cursor-zoom-in object-contain'"
                        class="bg-white"
                    >
                </div>
                <p class="mt-2 text-center text-xs text-base-content/55" x-text="zoom ? 'Geser untuk melihat bagian lain, ketuk untuk mengecilkan' : 'Ketuk foto untuk memperbesar'"></p>
            </div>
        </div>
    </div>
</template>