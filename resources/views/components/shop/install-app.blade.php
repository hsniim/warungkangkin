{{-- Ajakan memasang warung ke layar utama; hanya muncul bila peramban mendukung dan belum terpasang --}}
<div x-data x-cloak x-show="$store.install && $store.install.ready" {{ $attributes }}>
    <button type="button" x-on:click="$store.install.run()" class="flex w-full cursor-pointer items-center gap-3 rounded-2xl border border-base-300 bg-base-100 p-3 text-left active:bg-base-200">
        <img src="/icon.svg" alt="" class="size-10 rounded-xl">
        <span class="min-w-0 flex-1">
            <span class="block text-[13px] font-extrabold">Pasang di HP</span>
            <span class="block text-xs text-base-content/55">Buka warung langsung dari layar utama</span>
        </span>
        <x-shop.icon name="download" class="size-5 text-primary" />
    </button>
</div>