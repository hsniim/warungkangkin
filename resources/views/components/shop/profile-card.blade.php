{{--
    Kartu profil yang bisa dibuka: ringkasan (inisial, nama, nomor) selalu terlihat,
    pengaturan akun (data diri, password) tersimpan di dalamnya dan terbuka saat kartu diketuk.
    Terbuka otomatis bila ada galat validasi agar pesan kesalahan tidak tersembunyi.
--}}
@props(['name', 'phone' => null, 'hint' => 'Data diri dan password'])

<section
    x-data="{ open: {{ $errors->any() ? 'true' : 'false' }} }"
    {{ $attributes->class(['shop-block']) }}
>
    <button
        type="button"
        x-on:click="open = !open"
        :aria-expanded="open"
        aria-controls="profile-panel"
        class="flex w-full cursor-pointer items-center gap-3 text-left"
    >
        <span class="grid size-14 shrink-0 place-items-center rounded-full bg-accent text-xl font-extrabold text-white">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>
        <span class="min-w-0 flex-1">
            <span class="block truncate text-base font-extrabold">{{ $name }}</span>
            @if ($phone)
                <span class="block text-[13px] text-base-content/60">{{ $phone }}</span>
            @endif
            <span class="mt-0.5 block text-xs font-semibold text-primary" x-text="open ? 'Tutup pengaturan profil' : '{{ $hint }}'">{{ $hint }}</span>
        </span>
        <x-shop.icon name="chevron" class="size-4 shrink-0 text-base-content/40 transition" x-bind:class="open ? '-rotate-90' : 'rotate-90'" />
    </button>

    <div id="profile-panel" x-show="open" x-cloak x-transition.opacity.duration.150ms class="mt-4 space-y-5 border-t border-base-300 pt-4">
        {{ $slot }}
    </div>

    @isset($footer)
        {{ $footer }}
    @endisset
</section>