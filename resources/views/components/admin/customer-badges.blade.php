{{-- Status verifikasi nomor dan riwayat tidak diambil --}}
@props(['customer'])

<div {{ $attributes->class(['flex flex-wrap items-center gap-1.5']) }}>
    @if ($customer->phone_verified_at)
        <span class="shop-pill gap-1 bg-accent/12 text-primary"><x-shop.icon name="check" class="size-3.5" /> Terverifikasi</span>
    @else
        <span class="shop-pill bg-base-200 text-base-content/60">Belum Verifikasi</span>
    @endif
    @if ((int) $customer->no_show_count > 0)
        <span class="shop-pill gap-1 bg-error/12 text-error"><x-shop.icon name="alert" class="size-3.5" /> {{ (int) $customer->no_show_count }}x tidak diambil</span>
    @endif
</div>