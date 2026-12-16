@props(['trx', 'rp'])

<div class="space-y-3 border-t border-base-300 p-4 text-[13px]">
    <x-admin.order-flags :order="$trx" />

    <dl class="grid grid-cols-1 gap-1.5 sm:grid-cols-2">
        @foreach ([
            'Nomor WA' => $trx->customer_phone,
            'Status bayar' => $trx->payment_status === 'paid' ? 'Lunas' : $trx->payment_status,
            'Pesan masuk' => $trx->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB',
            'Selesai diambil' => $trx->updated_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') . ' WIB',
            'Jadwal ambil' => $trx->pickup_time_slot,
        ] as $label => $value)
            <div class="flex justify-between gap-3 sm:block">
                <dt class="text-xs text-base-content/55">{{ $label }}</dt>
                <dd class="text-right font-semibold sm:text-left">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <ul class="divide-y divide-base-300 border-t border-base-300">
        @foreach ($trx->items as $item)
            <li class="flex justify-between gap-3 py-2">
                <span><strong>{{ $item->qty }} ×</strong> {{ $item->product_name_snapshot }} <span class="text-base-content/55">({{ $item->unit_name_snapshot }}, {{ $rp($item->unit_price) }})</span></span>
                <span class="shrink-0 font-semibold">{{ $rp($item->subtotal) }}</span>
            </li>
        @endforeach
    </ul>

    @if ($trx->notes)
        <p class="rounded-xl bg-warning/15 px-3 py-2 text-warning-content">Catatan: {{ $trx->notes }}</p>
    @endif

    @if ($trx->payment_proof_path)
        <button type="button" data-zoom="{{ route('orders.payment-proof', ['order' => $trx->order_code]) }}" data-zoom-title="Bukti bayar {{ $trx->order_code }}" class="shop-btn shop-btn-quiet w-full">
            <x-shop.icon name="image" /> Lihat bukti bayar
        </button>
    @endif
</div>