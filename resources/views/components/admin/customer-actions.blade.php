{{-- Tombol aksi pelanggan, dipakai kartu dan tabel --}}
@props(['customer', 'table' => false])

<div {{ $attributes->class(['flex gap-2', 'justify-end !gap-1.5' => $table]) }}>
    <button type="button" wire:click="openEditModal({{ $customer->id }})" class="shop-btn shop-btn-quiet shop-btn-sm {{ $table ? '' : 'flex-1' }}">
        @unless ($table) <x-shop.icon name="edit" class="size-4" /> @endunless
        {{ $table ? 'Ubah' : 'Ubah / reset sandi' }}
    </button>
    <button type="button" wire:click="confirmDeleteCustomer({{ $customer->id }})" class="shop-btn shop-btn-sm text-error {{ $table ? 'hover:bg-error/8' : '' }}">
        @unless ($table) <x-shop.icon name="trash" class="size-4" /> @endunless
        Hapus
    </button>
</div>