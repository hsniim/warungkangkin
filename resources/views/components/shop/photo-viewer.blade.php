{{-- Pembesar foto, satu untuk seluruh sistem. Buka dengan atribut data-zoom pada tombol berisi foto --}}
<template x-data x-if="$store.photo.src">
    <div
        class="sheet !z-[70]"
        role="dialog"
        aria-modal="true"
        x-bind:aria-label="$store.photo.title"
        x-data="{ zoom: false }"
        x-trap.noscroll="true"
        x-on:keydown.escape.window="$store.photo.close()"
        x-on:keydown.arrow-left.window="$store.photo.step(-1); zoom = false"
        x-on:keydown.arrow-right.window="$store.photo.step(1); zoom = false"
        data-modal
        data-photo-viewer
    >
        <div class="sheet-backdrop" x-on:click="$store.photo.close()"></div>

        <div class="sheet-panel !max-h-[94dvh] !max-w-2xl">
            <div class="sheet-handle"></div>
            <div class="sheet-head">
                <h2 class="sheet-title min-w-0 flex-1" x-text="$store.photo.title"></h2>
                <span x-show="$store.photo.list.length > 1" style="display: none;" class="text-xs font-semibold tabular-nums text-base-content/55" x-text="($store.photo.index + 1) + '/' + $store.photo.list.length"></span>
                <button type="button" x-on:click="$store.photo.close()" class="shop-iconbtn" aria-label="Tutup foto">
                    <x-shop.icon name="x" />
                </button>
            </div>

            <div class="sheet-body">
                <div class="relative">
                    <div class="max-h-[68dvh] overflow-auto overscroll-contain rounded-xl bg-base-200">
                        <img
                            x-bind:src="$store.photo.src"
                            x-bind:alt="$store.photo.title"
                            x-on:click="zoom = ! zoom; $nextTick(() => { const box = $el.parentElement; box.scrollTo((box.scrollWidth - box.clientWidth) / 2, (box.scrollHeight - box.clientHeight) / 2) })"
                            x-bind:class="zoom ? 'w-[220%] max-w-none cursor-zoom-out' : 'max-h-[68dvh] w-full cursor-zoom-in object-contain'"
                            class="bg-white"
                        >
                    </div>
                    <template x-if="$store.photo.list.length > 1">
                        <div>
                            <button type="button" x-on:click="$store.photo.step(-1); zoom = false" class="absolute left-2 top-1/2 z-10 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-base-100/90 shadow-md" aria-label="Foto sebelumnya">
                                <x-shop.icon name="chevron" class="size-5 rotate-180" />
                            </button>
                            <button type="button" x-on:click="$store.photo.step(1); zoom = false" class="absolute right-2 top-1/2 z-10 grid size-10 -translate-y-1/2 place-items-center rounded-full bg-base-100/90 shadow-md" aria-label="Foto berikutnya">
                                <x-shop.icon name="chevron" class="size-5" />
                            </button>
                        </div>
                    </template>
                </div>
                <p class="mt-2 text-center text-xs text-base-content/55" x-text="zoom ? 'Geser untuk melihat bagian lain, ketuk untuk mengecilkan' : 'Ketuk foto untuk memperbesar'"></p>
            </div>
        </div>
    </div>
</template>