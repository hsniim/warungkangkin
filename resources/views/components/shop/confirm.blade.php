{{-- Dialog konfirmasi bergaya warung, pengganti confirm() bawaan peramban. Dipanggil lewat $store.dialog.ask({...}) --}}
<template x-data x-if="$store.dialog.open">
    <div
        class="sheet !z-[65]"
        role="alertdialog"
        aria-modal="true"
        x-bind:aria-label="$store.dialog.title"
        x-data
        x-trap.noscroll="true"
        x-on:keydown.escape.window="$store.dialog.close()"
        data-modal
    >
        <div class="sheet-backdrop" x-on:click="$store.dialog.close()"></div>

        <div class="sheet-panel">
            <div class="sheet-handle"></div>
            <div class="sheet-head">
                <h2 class="sheet-title min-w-0 flex-1" x-text="$store.dialog.title"></h2>
                <button type="button" x-on:click="$store.dialog.close()" class="shop-iconbtn" aria-label="Tutup">
                    <x-shop.icon name="x" />
                </button>
            </div>

            <div class="sheet-body">
                <p class="text-[13px] leading-relaxed text-base-content/75 [overflow-wrap:anywhere]" x-text="$store.dialog.text"></p>
            </div>

            <div class="sheet-foot">
                <button type="button" x-on:click="$store.dialog.close()" x-text="$store.dialog.cancel" class="shop-btn shop-btn-quiet"></button>
                <button type="button" x-on:click="$store.dialog.yes()" x-text="$store.dialog.ok" class="shop-btn" x-bind:class="$store.dialog.danger ? 'bg-error text-error-content' : 'shop-btn-primary'"></button>
            </div>
        </div>
    </div>
</template>