{{-- Lembar bawah / dialog untuk panel admin. $close = aksi Livewire penutup --}}
@props(['title', 'close', 'subtitle' => null, 'wide' => false, 'confirmClose' => null, 'backdrop' => true])

<div class="sheet" role="dialog" aria-modal="true" aria-label="{{ $title }}" x-data x-trap.noscroll="true" data-modal>
    <div class="sheet-backdrop" @if ($backdrop) wire:click="{{ $close }}" @endif></div>

    <div class="sheet-panel {{ $wide ? '!max-w-xl !max-h-[94dvh] lg:!max-w-3xl' : '' }}">
        <div class="sheet-handle"></div>

        <div class="sheet-head">
            <div class="min-w-0 flex-1">
                <h2 class="sheet-title">{{ $title }}</h2>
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

        <div class="sheet-body">
            {{ $slot }}
        </div>

        @isset($footer)
            <div class="sheet-foot">
                {{ $footer }}
            </div>
        @endisset
    </div>
</div>