{{-- Dialog konfirmasi bergaya warung, pengganti confirm() bawaan peramban. Dipanggil lewat $store.dialog.ask({...}) --}}
<template x-if="$store.dialog.open">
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

        <div class="sheet-panel !max-w-sm">
            <div class="sheet-handle"></div>

            <div class="min-h-0 overflow-y-auto px-5 pb-2 pt-4 text-center">
                <span class="mx-auto grid size-14 place-items-center rounded-full" x-bind:class="$store.dialog.danger ? 'bg-error/10 text-error' : 'bg-accent/12 text-primary'">
                    <x-shop.icon name="alert" class="size-7" />
                </span>
                <h2 class="mt-3 text-lg font-extrabold leading-snug" x-text="$store.dialog.title"></h2>
                <p class="mt-1 text-[13px] text-base-content/65 [overflow-wrap:anywhere]" x-text="$store.dialog.text"></p>
            </div>

            <div class="flex gap-2.5 px-5 py-4">
                <button type="button" x-on:click="$store.dialog.close()" x-text="$store.dialog.cancel" class="shop-btn shop-btn-quiet flex-1"></button>
                <button type="button" x-on:click="$store.dialog.yes()" x-text="$store.dialog.ok" class="shop-btn flex-1" x-bind:class="$store.dialog.danger ? 'bg-error text-error-content' : 'shop-btn-primary'"></button>
            </div>
        </div>
    </div>
</template>