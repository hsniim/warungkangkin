{{-- Tombol aksi produk, dipakai kartu dan tabel --}}
@props(['product', 'table' => false])

<div {{ $attributes->class($table ? 'flex justify-end gap-1.5' : 'flex items-center gap-2') }}>
    <button type="button" wire:click="openRestock({{ $product->id }})" class="shop-btn shop-btn-primary shop-btn-sm {{ $table ? '' : 'flex-1' }}">
        @unless ($table) <x-shop.icon name="plus" class="size-4" /> @endunless
        Restok
    </button>
    <button type="button" wire:click="openEditModal({{ $product->id }})" class="shop-btn shop-btn-quiet shop-btn-sm {{ $table ? '' : 'flex-1' }}">
        @unless ($table) <x-shop.icon name="edit" class="size-4" /> @endunless
        Ubah
    </button>
    <button type="button" wire:click="openStockHistory({{ $product->id }})" class="shop-btn shop-btn-quiet shop-btn-sm {{ $table ? '!px-2' : '!px-2.5' }}" aria-label="Riwayat stok {{ $product->name }}" title="Riwayat stok">
        <x-shop.icon name="history" class="size-4" />
    </button>
</div>