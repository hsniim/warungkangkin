{{-- Ajakan memasang warung ke layar utama; hanya muncul bila peramban mendukung dan belum terpasang.
     Dengan dismiss-key, ajakan bisa ditutup dan ingatannya disimpan di peramban (localStorage). --}}
@props(['dismissKey' => null])

<div
    x-data="{
        key: @js($dismissKey ? 'wk-install-dismissed-' . $dismissKey : null),
        hidden: false,
        init() {
            try { this.hidden = !!(this.key && localStorage.getItem(this.key)); } catch (e) { this.hidden = false; }
        },
        dismiss() {
            this.hidden = true;
            try { if (this.key) localStorage.setItem(this.key, '1'); } catch (e) {}
        },
    }"
    x-cloak
    x-show="!hidden && $store.install && $store.install.ready"
    {{ $attributes }}
>
    <div class="flex items-center gap-1 rounded-2xl border border-base-300 bg-base-100 pr-2 active:bg-base-200">
        <button type="button" x-on:click="$store.install.run()" class="flex min-w-0 flex-1 cursor-pointer items-center gap-3 p-3 text-left">
            <img src="/icon.svg" alt="" class="size-10 rounded-xl">
            <span class="min-w-0 flex-1">
                <span class="block text-[13px] font-extrabold">Pasang di HP</span>
                <span class="block text-xs text-base-content/55">Buka warung langsung dari layar utama</span>
            </span>
            <x-shop.icon name="download" class="size-5 text-primary" />
        </button>
        @if ($dismissKey)
            <button type="button" x-on:click="dismiss()" class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-full text-base-content/50 active:bg-base-200" aria-label="Tutup ajakan pasang">
                <x-shop.icon name="x" class="size-4" />
            </button>
        @endif
    </div>
</div>