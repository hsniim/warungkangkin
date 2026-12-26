{{--
    Pilihan satu nilai untuk formulir (pengganti <select> bawaan peramban), gaya sama dengan dropdown filter.
    model: nama properti Livewire; options: [['value' => ..., 'label' => ...]]; value: nilai saat ini;
    live: kirim ke server seketika (default hanya disimpan saat formulir dikirim).
    Menu selalu berupa lembar dari bawah layar agar tidak terpotong di dalam jendela modal.
--}}
@props(['model', 'options', 'value' => null, 'placeholder' => 'Pilih', 'live' => false, 'id' => null, 'title' => null])

@php
    $options = collect($options);
    $current = $options->first(fn ($o) => (string) $o['value'] === (string) $value);
@endphp

{{-- Pilihan dipegang di sisi peramban agar label langsung berubah walau nilai baru dikirim ke server nanti (saat formulir disimpan).
     wire:key memuat nilai server: bila server mengubah nilainya (mis. formulir direset), komponen dibuat ulang dengan nilai baru. --}}
<div
    wire:key="select-{{ $model }}-{{ $value }}"
    x-data="{ open: false, selected: @js((string) $value), labels: @js($options->mapWithKeys(fn ($o) => [(string) $o['value'] => $o['label']])), placeholder: @js($placeholder) }"
    x-on:keydown.escape.window="open = false"
    {{ $attributes }}
>
    <button
        type="button"
        @if ($id) id="{{ $id }}" @endif
        x-on:click="open = true"
        aria-haspopup="listbox"
        :aria-expanded="open"
        class="shop-input flex w-full cursor-pointer items-center justify-between gap-2 text-left"
    >
        <span class="truncate" :class="labels[selected] ? '' : 'text-base-content/45'" x-text="labels[selected] ?? placeholder">{{ $current['label'] ?? $placeholder }}</span>
        <x-shop.icon name="chevron" class="size-4 shrink-0 rotate-90 text-base-content/45" />
    </button>

    <div x-show="open" x-cloak x-transition.opacity.duration.150ms x-on:click="open = false" class="fixed inset-0 z-[60] bg-black/40"></div>

    <div
        x-show="open"
        x-cloak
        role="listbox"
        aria-label="{{ $title ?? $placeholder }}"
        class="fixed inset-x-0 bottom-0 z-[70] max-h-[70dvh] overflow-y-auto rounded-t-2xl bg-base-100 px-2 pt-2 shadow-2xl sm:inset-x-auto sm:bottom-6 sm:left-1/2 sm:w-full sm:max-w-sm sm:-translate-x-1/2 sm:rounded-2xl"
        style="padding-bottom: calc(0.5rem + env(safe-area-inset-bottom))"
    >
        @if ($title)
            <p class="px-3 pb-1.5 pt-1 text-xs font-bold text-base-content/55">{{ $title }}</p>
        @endif
        @foreach ($options as $option)
            <button
                type="button"
                role="option"
                x-on:click="selected = @js((string) $option['value']); $wire.$set('{{ $model }}', @js($option['value']), {{ $live ? 'true' : 'false' }}); open = false"
                class="flex min-h-11 w-full cursor-pointer items-center gap-3 rounded-xl px-3 py-2 text-left text-[14px] transition active:bg-base-200"
                :class="selected === @js((string) $option['value']) ? 'bg-accent/10 font-bold text-primary' : 'font-medium'"
                :aria-selected="selected === @js((string) $option['value'])"
            >
                <span class="min-w-0 flex-1 truncate">{{ $option['label'] }}</span>
                <span x-show="selected === @js((string) $option['value'])" class="shrink-0"><x-shop.icon name="check" class="size-4" /></span>
            </button>
        @endforeach
    </div>
</div>