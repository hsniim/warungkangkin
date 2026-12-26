{{-- Aksi pojok kanan atas halaman pembeli: notifikasi lalu hubungi admin (headset selalu paling kanan) --}}
@props(['waText' => null, 'bell' => true])

<div {{ $attributes->merge(['class' => 'flex shrink-0 items-center']) }}>
    @if ($bell)
        <x-shop.bell-button />
    @endif
    <x-shop.contact-button :text="$waText" />
</div>