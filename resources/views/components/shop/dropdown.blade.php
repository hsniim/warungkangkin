{{--
    Dropdown filter bergaya Warung Kangkin (menggantikan <select> bawaan peramban dan deretan chip).
    Ponsel: lembar dari bawah layar. Layar lebar: menu melayang di bawah tombol.

    iconOnly: tombol hanya ikon (label tetap dibacakan pembaca layar); panel rata kanan
    fill: tombol selebar sel induknya (dipakai pada baris filter berkolom sama lebar)
    options: daftar ['label' => string, 'click' => ekspresi Alpine/Livewire, 'active' => bool atau 'activeExpr' => ekspresi JS, 'default' => bool]
    multiple: pilihan tidak menutup menu (untuk penyaring yang bisa digabung)
    summary / summaryExpr: teks nilai terpilih di tombol (server atau Alpine); kosong = belum memfilter
    activeExpr: ekspresi JS bila status aktif dihitung di sisi peramban (mis. tab Alpine)
--}}
@props(['label', 'options', 'multiple' => false, 'title' => null, 'showSummary' => true, 'summaryExpr' => null, 'activeExpr' => null, 'icon' => null, 'fill' => false, 'iconOnly' => false])

@php
    $options = collect($options);
    $chosen = $options->filter(fn ($o) => ! empty($o['active']) && empty($o['default']));
    $summary = ($summaryExpr || ! $showSummary) ? null : match (true) {
        $chosen->count() > 1 => $chosen->count() . ' dipilih',
        $chosen->count() === 1 => $chosen->first()['label'],
        default => null,
    };
    $btnActive = $activeExpr ?? ($chosen->isNotEmpty() ? 'true' : 'false');
@endphp

<div
    x-data="{ open: false }"
    x-on:keydown.escape.window="open = false"
    x-on:livewire:navigating.window="open = false"
    {{ $attributes->class(['relative shrink-0']) }}
>
    <button
        type="button"
        x-on:click="open = !open"
        :aria-expanded="open"
        aria-haspopup="listbox"
        @if ($iconOnly) aria-label="{{ $title ?? $label }}" title="{{ $title ?? $label }}" @endif
        @class(['shop-chip max-w-full', 'w-full justify-between' => $fill && ! $iconOnly, 'size-9 justify-center !gap-0 !px-0 md:w-auto md:!gap-1.5 md:!px-3.5' => $iconOnly])
        :class="{{ $btnActive }} && 'shop-chip-active'"
    >
        <span class="flex min-w-0 items-center gap-1.5 truncate">
            @if ($icon)<x-shop.icon :name="$icon" class="{{ $iconOnly ? 'size-[18px]' : 'size-4' }}" />@endif
            <span @class(['truncate', 'sr-only md:not-sr-only' => $iconOnly])>{{ $label }}@if ($summaryExpr && $showSummary)<template x-if="{{ $summaryExpr }}"><span>: <span x-text="{{ $summaryExpr }}"></span></span></template>@elseif ($summary): {{ $summary }}@endif</span>
        </span>
        @unless ($iconOnly)
            <x-shop.icon name="chevron" class="size-3.5 shrink-0 transition" x-bind:class="open ? '-rotate-90' : 'rotate-90'" />
        @endunless
    </button>

    {{-- Latar gelap hanya di ponsel --}}
    <div x-show="open" x-cloak x-transition.opacity.duration.150ms x-on:click="open = false" class="fixed inset-0 z-40 bg-black/40 md:hidden"></div>

    <div
        x-show="open"
        x-cloak
        x-transition.opacity.duration.120ms
        x-on:click.outside="open = false"
        role="listbox"
        aria-label="{{ $title ?? $label }}"
        class="fixed inset-x-0 bottom-0 z-50 max-h-[70dvh] overflow-y-auto rounded-t-2xl bg-base-100 px-2 pt-2 shadow-2xl md:absolute md:inset-x-auto md:bottom-auto md:top-full md:left-0 md:mt-2 md:max-h-80 md:w-64 md:rounded-2xl md:border md:border-base-300 md:pb-2 md:shadow-lg"
        style="padding-bottom: calc(0.5rem + env(safe-area-inset-bottom))"
    >
        <p class="px-3 pb-1.5 pt-1 text-xs font-bold text-base-content/55 md:hidden">{{ $title ?? $label }}</p>

        @foreach ($options as $option)
            @php
                $isActive = $option['activeExpr'] ?? (! empty($option['active']) ? 'true' : 'false');
            @endphp
            <button
                type="button"
                role="option"
                wire:key="dd-{{ md5($label . $loop->index) }}"
                :aria-selected="{{ $isActive }}"
                x-on:click="{{ $option['click'] }}@unless ($multiple); open = false @endunless"
                class="flex min-h-11 w-full cursor-pointer items-center gap-3 rounded-xl px-3 py-2 text-left text-[14px] transition active:bg-base-200"
                :class="{{ $isActive }} ? 'bg-accent/10 font-bold text-primary' : 'font-medium'"
            >
                @if ($multiple)
                    <span class="grid size-5 shrink-0 place-items-center rounded-md border" :class="{{ $isActive }} ? 'border-accent bg-accent text-white' : 'border-base-300'">
                        <x-shop.icon name="check" class="size-3.5" x-show="{{ $isActive }}" />
                    </span>
                @endif
                <span class="min-w-0 flex-1 truncate">{{ $option['label'] }}</span>
                @unless ($multiple)
                    <x-shop.icon name="check" class="size-4 shrink-0" x-show="{{ $isActive }}" />
                @endunless
            </button>
        @endforeach
    </div>
</div>