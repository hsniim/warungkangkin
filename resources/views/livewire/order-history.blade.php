<div class="space-y-4">
    <div>
        <h1 class="font-bold text-lg">Lacak Pesanan</h1>
        <p class="text-xs text-base-content/60">Masukkan nomor WhatsApp atau kode pesanan (contoh: WK-...)</p>
    </div>

    <input
        type="text"
        wire:model.live.debounce.300ms="query"
        placeholder="Ketik nomor WhatsApp atau kode WK-..."
        class="input input-bordered w-full bg-base-100 rounded-xl shadow-xs"
    />

    @if (trim($query) === '')
        <div class="bg-base-100 rounded-2xl p-8 text-center shadow-xs">
            <p class="text-3xl mb-2">🧾</p>
            <p class="font-semibold text-sm">Belum ada pencarian</p>
            <p class="text-xs text-base-content/60 mt-1">Ketik nomor WhatsApp yang kamu pakai saat memesan.</p>
        </div>
    @elseif ($orders->isEmpty())
        <div class="bg-base-100 rounded-2xl p-8 text-center shadow-xs">
            <p class="text-3xl mb-2">🔎</p>
            <p class="font-semibold text-sm">Pesanan tidak ditemukan</p>
            <p class="text-xs text-base-content/60 mt-1">Pastikan nomor WhatsApp atau kode nota sudah sesuai.</p>
        </div>
    @else
        <div class="space-y-2.5">
            @foreach ($orders as $order)
                <a
                    href="{{ route('orders.show', ['order' => $order->order_code]) }}"
                    wire:key="ord-{{ $order->id }}"
                    wire:navigate
                    class="block bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 hover:border-primary transition"
                >
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-sm text-primary">{{ $order->order_code }}</span>
                        <span class="badge badge-sm badge-ghost uppercase font-semibold">{{ $order->order_status }}</span>
                    </div>
                    <p class="text-xs text-base-content/60 mt-1">
                        {{ $order->created_at->format('d M Y, H:i') }} · {{ $order->items_count }} macam barang
                    </p>
                    <div class="flex items-center justify-between mt-2 pt-2 border-t border-base-200">
                        <span class="text-xs uppercase font-medium text-base-content/70">{{ $order->payment_method }}</span>
                        <span class="font-extrabold text-sm">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif
</div>