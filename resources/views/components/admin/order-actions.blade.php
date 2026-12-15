{{-- Tombol aksi pesanan, dipakai kartu (ponsel) dan tabel (desktop) agar cukup diubah sekali --}}
@props(['order', 'storeName', 'table' => false])

@php
    $closed = in_array($order->order_status, ['completed', 'cancelled'], true);
    $canVerify = ! $closed && $order->payment_status !== 'paid' && in_array($order->payment_method, ['qris', 'transfer'], true);
    $canReady = in_array($order->order_status, ['confirmed', 'packing'], true);
    $canComplete = $order->order_status === 'ready_for_pickup';

    $waCust = preg_replace('/^0/', '62', preg_replace('/\D+/', '', $order->customer_phone));
    $waReadyMsg = urlencode("Halo Kak *{$order->customer_name}*, pesanan Anda di *{$storeName}* dengan kode nota *{$order->order_code}* sudah *SIAP DIAMBIL* di warung. Terima kasih!");

    $size = $table ? 'shop-btn-sm' : '!px-3';
    $next = $table ? 'shop-btn-sm' : 'order-3 flex-1 !px-3';
@endphp

@unless ($closed)
    <div {{ $attributes->class($table ? 'ml-auto flex w-36 flex-col gap-1.5' : 'flex flex-wrap gap-2') }}>
        @if ($canVerify)
            <button type="button" wire:click="askVerifyPayment({{ $order->id }})" class="shop-btn {{ $next }} {{ $canReady || $canComplete ? 'shop-btn-outline' : 'shop-btn-primary' }}">Tandai lunas</button>
        @endif
        @if ($canReady)
            <button type="button" wire:click="askUpdateOrderStatus({{ $order->id }}, 'ready_for_pickup')" class="shop-btn shop-btn-primary {{ $next }}">Siap diambil</button>
        @endif
        @if ($canComplete)
            <button type="button" wire:click="askUpdateOrderStatus({{ $order->id }}, 'completed')" class="shop-btn shop-btn-primary {{ $next }}">Sudah diambil</button>
            <a href="https://wa.me/{{ $waCust }}?text={{ $waReadyMsg }}" target="_blank" rel="noopener" class="shop-btn shop-btn-outline {{ $table ? 'shop-btn-sm' : 'order-1 w-full' }}">
                @unless ($table) <x-shop.icon name="chat" /> @endunless
                {{ $table ? 'Kabari via WA' : 'Kabari pembeli lewat WA' }}
            </a>
        @endif
        <button type="button" wire:click="askCancelOrder({{ $order->id }})" class="shop-btn text-error {{ $size }} {{ $table ? 'hover:bg-error/8' : 'order-2 shrink-0' }}">Batalkan</button>
    </div>
@endunless