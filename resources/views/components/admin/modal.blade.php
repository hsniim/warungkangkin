{{-- Lembar bawah / dialog untuk panel admin. $close = aksi Livewire penutup --}}
@props(['title', 'close', 'subtitle' => null, 'wide' => false, 'confirmClose' => null, 'backdrop' => true])

<div class="sheet" role="dialog" aria-modal="true" aria-label="{{ $title }}" x-data x-trap.noscroll="true" data-modal>
    <div class="sheet-backdrop" @if ($backdrop) wire:click="{{ $close }}" @endif></div>

    <div class="sheet-panel {{ $wide ? '!max-w-xl !max-h-[94dvh] lg:!max-w-3xl lg:!rounded-2xl' : 'lg:!rounded-2xl' }}">
        <div class="sheet-handle"></div>

        <div class="flex shrink-0 items-center gap-3 border-b border-base-300 py-2 pl-5 pr-3">
            <div class="min-w-0 flex-1">
                <h2 class="truncate text-base font-extrabold">{{ $title }}</h2>
                @if ($subtitle)
                    <p class="truncate text-xs text-base-content/55">{{ $subtitle }}</p>
                @endif
            </div>
            @if ($confirmClose)
                <button type="button" x-on:click="$store.dialog.ask({ title: 'Tutup formulir?', text: @js($confirmClose), ok: 'Tutup', cancel: 'Lanjut isi', danger: true, action: () => $wire.{{ $close }} })" class="shop-iconbtn" aria-label="Tutup">
                    <x-shop.icon name="x" />
                </button>
            @else
                <button type="button" wire:click="{{ $close }}" class="shop-iconbtn" aria-label="Tutup">
                    <x-shop.icon name="x" />
                </button>
            @endif
        </div>

        <div class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-5">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="flex shrink-0 gap-2.5 border-t border-base-300 px-5 py-3">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>