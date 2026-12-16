{{-- Penanda pesanan COD: terlambat diambil / dibatalkan otomatis karena tidak diambil --}}
@props(['order'])

@php
    $isActive = ! in_array($order->order_status, ['completed', 'cancelled'], true);
    $overdue = $order->payment_method === 'cod' && $isActive && $order->overdue_notified_at !== null;
    $noShow = $order->order_status === 'cancelled' && $order->cancellation_reason === 'cod_no_show';
@endphp

@if ($overdue || $noShow)
    <div {{ $attributes->class(['flex flex-wrap gap-1.5']) }}>
        @if ($overdue)
            <span class="shop-pill gap-1 bg-error/12 text-error"><x-shop.icon name="alert" class="size-3.5" /> Terlambat Diambil</span>
        @endif
        @if ($noShow)
            <span class="shop-pill bg-base-200 text-base-content/70">Dibatalkan Otomatis (Tidak Diambil)</span>
        @endif
    </div>
@endif