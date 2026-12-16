{{-- Tombol aksi pelanggan, dipakai kartu dan tabel --}}
@props(['customer', 'table' => false, 'canVerify' => false])

<div {{ $attributes->class(['flex gap-2', 'flex-wrap justify-end !gap-1.5' => $table, 'flex-wrap' => ! $table]) }}>
    @if ($canVerify && $customer->phone_verified_at === null)
        <button type="button" x-on:click="$store.dialog.ask({ title: 'Verifikasi manual?', text: @js('Tandai nomor ' . $customer->phone . ' milik ' . $customer->name . ' sebagai terverifikasi tanpa cek WhatsApp. Lakukan hanya bila Anda yakin nomor ini benar milik pelanggan.'), ok: 'Ya, tandai', cancel: 'Batal', action: () => $wire.verifyCustomerPhone({{ $customer->id }}) })" class="shop-btn shop-btn-outline shop-btn-sm {{ $table ? '' : 'w-full' }}">
            @unless ($table) <x-shop.icon name="check" class="size-4" /> @endunless
            Verifikasi Manual
        </button>
    @endif
    <button type="button" wire:click="openEditModal({{ $customer->id }})" class="shop-btn shop-btn-quiet shop-btn-sm {{ $table ? '' : 'flex-1' }}">
        @unless ($table) <x-shop.icon name="edit" class="size-4" /> @endunless
        {{ $table ? 'Ubah' : 'Ubah / reset sandi' }}
    </button>
    <button type="button" wire:click="confirmDeleteCustomer({{ $customer->id }})" class="shop-btn shop-btn-sm text-error {{ $table ? 'hover:bg-error/8' : '' }}">
        @unless ($table) <x-shop.icon name="trash" class="size-4" /> @endunless
        Hapus
    </button>
</div>