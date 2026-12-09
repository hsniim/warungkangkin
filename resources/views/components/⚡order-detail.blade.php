@php
    $statusLabels = [
        'pending' => ['text' => 'Menunggu Pembayaran', 'badge' => 'badge-warning'],
        'confirmed' => ['text' => 'Pesanan Diterima', 'badge' => 'badge-info'],
        'packing' => ['text' => 'Sedang Dikemas', 'badge' => 'badge-info'],
        'ready_for_pickup' => ['text' => 'Siap Diambil di Warung', 'badge' => 'badge-success'],
        'completed' => ['text' => 'Selesai Diambil', 'badge' => 'badge-neutral'],
        'cancelled' => ['text' => 'Dibatalkan', 'badge' => 'badge-error'],
    ];

    $currentStatus = $statusLabels[$order->order_status] ?? ['text' => $order->order_status, 'badge' => 'badge-ghost'];

    // Link WhatsApp cepat ke nomor Admin Warung Kangkin
    $waAdmin = '6281234567890';
    $waText = urlencode("Halo Warung Kangkin, saya ingin konfirmasi pesanan *{$order->order_code}* atas nama *{$order->customer_name}* (Total: Rp " . number_format($order->total_amount, 0, ',', '.') . ").");
@endphp

<div class="space-y-4 pb-6">
    {{-- Header Status Nota --}}
    <div class="bg-base-100 p-5 rounded-2xl shadow-xs border border-base-200 text-center space-y-2">
        <span class="badge {{ $currentStatus['badge'] }} font-semibold py-3 px-3">
            {{ $currentStatus['text'] }}
        </span>
        <h1 class="font-extrabold text-xl tracking-wide">{{ $order->order_code }}</h1>
        <p class="text-xs text-base-content/60">
            Jadwal Ambil: <span class="font-semibold text-base-content">{{ $order->pickup_time_slot }}</span>
        </p>
    </div>

    {{-- Instruksi Pembayaran Non-Tunai (Transfer / QRIS) --}}
    @if (in_array($order->payment_method, ['transfer', 'qris']) && $order->order_status !== 'cancelled')
        <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-sm">
                    {{ $order->payment_method === 'qris' ? 'Pembayaran via QRIS' : 'Pembayaran via Transfer Bank' }}
                </h2>
                @if ($order->payment_status === 'paid')
                    <span class="badge badge-success badge-sm font-semibold">Lunas</span>
                @elseif ($order->payment_status === 'waiting_verification')
                    <span class="badge badge-warning badge-sm font-semibold">Menunggu Dicek</span>
                @else
                    <span class="badge badge-error badge-sm font-semibold">Belum Dibayar</span>
                @endif
            </div>

            @if ($order->payment_status === 'unpaid')
                @foreach ($paymentAccounts as $account)
                    <div class="p-3 rounded-xl bg-base-200/70 space-y-2">
                        <p class="text-xs text-base-content/70 font-medium">{{ $account->provider_name }} · a.n. {{ $account->account_holder }}</p>

                        @if ($account->type === 'transfer' && $account->account_number)
                            <div
                                x-data="{ copied: false }"
                                class="flex items-center justify-between bg-base-100 px-3 py-2 rounded-lg border border-base-300"
                            >
                                <span class="font-mono font-bold text-base">{{ $account->account_number }}</span>
                                <button
                                    type="button"
                                    x-on:click="navigator.clipboard.writeText('{{ $account->account_number }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="btn btn-xs btn-primary"
                                >
                                    <span x-show="!copied">Salin</span>
                                    <span x-show="copied">Tersalin!</span>
                                </button>
                            </div>
                        @endif

                        @if ($account->type === 'qris')
                            @if ($account->qr_image_path)
                                <img src="{{ asset('storage/' . $account->qr_image_path) }}" alt="QRIS Warung Kangkin" class="w-56 mx-auto rounded-xl border border-base-300">
                            @else
                                <div class="p-4 text-center bg-base-100 rounded-xl border border-dashed border-base-300 text-xs text-base-content/70">
                                    Gambar QRIS belum diunggah admin. Silakan scan QRIS di meja warung atau hubungi WhatsApp warung.
                                </div>
                            @endif
                        @endif
                    </div>
                @endforeach

                {{-- Form Upload Bukti Pembayaran --}}
                <form wire:submit="uploadProof" class="space-y-2 pt-1">
                    <label class="block text-xs font-semibold">Unggah Bukti Pembayaran</label>
                    <input
                        type="file"
                        wire:model="paymentProof"
                        accept="image/*"
                        class="file-input file-input-bordered file-input-sm w-full rounded-xl"
                    />
                    @error('paymentProof') <p class="text-error text-xs">{{ $message }}</p> @enderror

                    <div wire:loading wire:target="paymentProof" class="text-xs text-primary font-medium">
                        Mengunggah pratinjau gambar...
                    </div>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        class="btn btn-primary btn-sm w-full rounded-xl font-bold"
                    >
                        Kirim Bukti Pembayaran
                    </button>
                </form>
            @elseif ($order->payment_proof_path)
                <div class="space-y-2">
                    <p class="text-xs text-base-content/60">Bukti pembayaran yang diunggah:</p>
                    <img src="{{ asset('storage/' . $order->payment_proof_path) }}" alt="Bukti Bayar" class="max-h-56 rounded-xl border border-base-300 object-contain">
                </div>
            @endif
        </div>
    @endif

    {{-- Rincian Barang --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
        <div class="flex justify-between text-xs text-base-content/70">
            <span>Pemesan: <strong class="text-base-content">{{ $order->customer_name }}</strong></span>
            <span>Metode: <strong class="uppercase text-base-content">{{ $order->payment_method }}</strong></span>
        </div>

        <div class="divide-y divide-base-200 border-t border-base-200">
            @foreach ($order->items as $item)
                <div class="py-2.5 flex justify-between items-start text-sm gap-2">
                    <div>
                        <p class="font-medium">{{ $item->product_name_snapshot }}</p>
                        <p class="text-xs text-base-content/60">
                            {{ $item->qty }}x {{ $item->unit_name_snapshot }} (@ Rp {{ number_format($item->unit_price, 0, ',', '.') }})
                        </p>
                    </div>
                    <span class="font-semibold shrink-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>

        @if ($order->notes)
            <div class="p-2.5 rounded-xl bg-base-200/70 text-xs">
                <span class="font-semibold">Catatan:</span> {{ $order->notes }}
            </div>
        @endif

        <div class="pt-2 border-t border-base-200 flex justify-between items-center">
            <span class="font-bold text-sm">Total Bayar</span>
            <span class="font-extrabold text-lg text-primary">
                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
            </span>
        </div>
    </div>

    {{-- Tombol Aksi --}}
    <div class="space-y-2">
        <a
            href="https://wa.me/{{ $waAdmin }}?text={{ $waText }}"
            target="_blank"
            rel="noopener"
            class="btn btn-outline btn-success w-full rounded-xl font-bold"
        >
            Konfirmasi ke WhatsApp Warung
        </a>

        <a href="{{ route('home') }}" wire:navigate class="btn btn-ghost w-full rounded-xl text-sm">
            ← Kembali Belanja
        </a>
    </div>
</div>