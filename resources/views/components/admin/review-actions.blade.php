{{-- Tombol moderasi ulasan, dipakai kartu dan tabel --}}
@props(['review', 'table' => false])

<div {{ $attributes->class($table ? 'ml-auto flex w-32 flex-col gap-1.5' : 'flex flex-wrap items-center gap-2') }}>
    @if ($review->moderation_status !== 'approved')
        <button type="button" wire:click="askAction({{ $review->id }}, 'approve')" class="shop-btn shop-btn-primary shop-btn-sm {{ $table ? '' : 'order-3 ml-auto' }}">Tayangkan</button>
    @endif
    @if ($review->moderation_status !== 'hidden')
        <button type="button" wire:click="askAction({{ $review->id }}, 'hide')" class="shop-btn shop-btn-quiet shop-btn-sm {{ $table ? '' : 'order-2' }}">Sembunyikan</button>
    @endif
    <button type="button" wire:click="askAction({{ $review->id }}, 'delete')" class="shop-btn shop-btn-sm text-error {{ $table ? 'hover:bg-error/8' : 'order-1 mr-auto !px-2' }}">
        @unless ($table) <x-shop.icon name="trash" class="size-4" /> @endunless
        Hapus
    </button>
</div>