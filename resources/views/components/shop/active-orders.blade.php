{{-- Daftar pesanan yang sedang berjalan (belum dibayar, diproses, siap diambil) --}}
@props(['orders', 'summary'])

@php
    $tracker = app(\App\Services\ActiveOrderService::class);
@endphp

<section class="shop-block" aria-labelledby="active-orders-title">
    <div class="flex items-center justify-between gap-3">
        <h2 id="active-orders-title" class="shop-title">Pesanan aktif</h2>
        <a href="{{ route('orders.index') }}" wire:navigate class="text-xs font-bold text-primary">Semua pesanan</a>
    </div>

    @if ($orders->isEmpty())
        <p class="mt-2 text-[13px] text-base-content/60">Belum ada pesanan yang sedang berjalan.</p>
    @else
        <div class="mt-2.5 flex flex-wrap gap-1.5">
            @if ($summary['unpaid'] > 0)
                <span class="shop-pill bg-warning/20 text-warning-content">{{ $summary['unpaid'] }} belum dibayar</span>
            @endif
            @if ($summary['processing'] > 0)
                <span class="shop-pill bg-info/12 text-info">{{ $summary['processing'] }} diproses</span>
            @endif
            @if ($summary['ready'] > 0)
                <span class="shop-pill bg-primary text-primary-content">{{ $summary['ready'] }} siap diambil</span>
            @endif
        </div>

        <ul class="mt-3 space-y-2">
            @foreach ($orders as $order)
                @php
                    [$label, $tone] = $tracker->label($order);
                    $ready = $order->order_status === 'ready_for_pickup';
                @endphp
                <li wire:key="active-order-{{ $order->id }}">
                    <a
                        href="{{ route('orders.show', ['order' => $order->order_code, 'token' => $order->access_token]) }}"
                        wire:navigate
                        class="block rounded-xl border p-3 transition active:scale-[0.99] {{ $ready ? 'border-primary bg-accent/8' : 'border-base-300' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="truncate text-[13px] font-extrabold">{{ $order->order_code }}</span>
                            <span class="shop-pill {{ $tone }}">{{ $label }}</span>
                        </div>
                        @if ($ready)
                            <p class="mt-1.5 text-[13px] font-semibold text-primary">Pesanan sudah siap. Tunjukkan kode ini di warung.</p>
                        @endif
                        <p class="mt-1.5 flex items-center justify-between gap-3 text-xs text-base-content/60">
                            <span class="truncate">Ambil: {{ $order->pickup_time_slot }}</span>
                            <span class="shrink-0 font-bold text-base-content">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</span>
                        </p>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</section>