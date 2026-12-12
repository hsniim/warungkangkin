<div @if (! $inspectingOrderId) wire:poll.10s @endif class="space-y-4">
    {{-- Bar Status Operasional Warung (1-Klik Buka / Tutup Sementara) --}}
    <div class="bg-base-100 p-3.5 rounded-2xl shadow-xs border border-base-200 flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 min-w-0">
            <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $storeSetting->is_open ? 'bg-success animate-pulse' : 'bg-error' }}"></span>
            <div class="min-w-0">
                <p class="font-bold text-xs truncate">
                    {{ $storeSetting->is_open ? 'Warung BUKA' : 'Warung TUTUP SEMENTARA' }}
                </p>
                <p class="text-[11px] text-base-content/60">
                    Jam: {{ $storeSetting->open_time }} - {{ $storeSetting->close_time }} WIB · Auto-refresh 10 dtk
                </p>
            </div>
        </div>

        <button
            type="button"
            wire:click="toggleStoreOpen"
            class="btn btn-xs rounded-xl font-bold shrink-0 {{ $storeSetting->is_open ? 'btn-outline btn-error' : 'btn-success text-success-content' }}"
        >
            {{ $storeSetting->is_open ? 'Tutup Sementara' : 'Buka Warung' }}
        </button>
    </div>

{{-- Ringkasan Tutup Kasir Harian (Klik untuk Laporan Lengkap) --}}
    <a
        href="{{ route('admin.reports') }}"
        wire:navigate
        class="block bg-base-100 p-3.5 rounded-2xl shadow-xs border border-base-200 hover:border-primary/50 transition space-y-2"
    >
        <div class="flex items-center justify-between">
            <p class="text-xs font-bold text-base-content/80">💰 Rekap Selesai Hari Ini ({{ $nowWib->format('d M Y') }})</p>
            <span class="text-[11px] font-bold text-primary">Laporan Lengkap ({!! $dailySummary['count'] !!} nota) →</span>
        </div>

        <div class="grid grid-cols-3 gap-2 text-xs">
            <div class="p-2 rounded-xl bg-base-200/60">
                <p class="text-[11px] text-base-content/60">Tunai (COD)</p>
                <p class="font-bold text-base-content mt-0.5">Rp {{ number_format($dailySummary['cash'], 0, ',', '.') }}</p>
            </div>
            <div class="p-2 rounded-xl bg-base-200/60">
                <p class="text-[11px] text-base-content/60">QRIS / Transfer</p>
                <p class="font-bold text-base-content mt-0.5">Rp {{ number_format($dailySummary['non_cash'], 0, ',', '.') }}</p>
            </div>
            <div class="p-2 rounded-xl bg-primary/10 border border-primary/20">
                <p class="text-[11px] text-primary font-medium">Total Omzet</p>
                <p class="font-extrabold text-primary mt-0.5">Rp {{ number_format($dailySummary['total'], 0, ',', '.') }}</p>
            </div>
        </div>
    </a>

    {{-- Ringkasan Antrean Cepat --}}
    <div class="grid grid-cols-3 gap-2.5">
        <button
            type="button"
            wire:click="setFilter('waiting_verification')"
            class="bg-base-100 p-3 rounded-2xl border text-left transition cursor-pointer {{ $statusFilter === 'waiting_verification' ? 'border-warning ring-1 ring-warning' : 'border-base-200' }}"
        >
            <p class="text-xs text-base-content/60">Cek Bukti Bayar</p>
            <p class="text-xl font-extrabold text-warning mt-0.5">{{ $counts['waiting_verification'] }}</p>
        </button>

        <button
            type="button"
            wire:click="setFilter('confirmed')"
            class="bg-base-100 p-3 rounded-2xl border text-left transition cursor-pointer {{ $statusFilter === 'confirmed' ? 'border-info ring-1 ring-info' : 'border-base-200' }}"
        >
            <p class="text-xs text-base-content/60">Perlu Dikemas</p>
            <p class="text-xl font-extrabold text-info mt-0.5">{{ $counts['to_pack'] }}</p>
        </button>

        <button
            type="button"
            wire:click="setFilter('ready_for_pickup')"
            class="bg-base-100 p-3 rounded-2xl border text-left transition cursor-pointer {{ $statusFilter === 'ready_for_pickup' ? 'border-success ring-1 ring-success' : 'border-base-200' }}"
        >
            <p class="text-xs text-base-content/60">Siap Diambil</p>
            <p class="text-xl font-extrabold text-success mt-0.5">{{ $counts['ready'] }}</p>
        </button>
    </div>

    {{-- Pencarian & Filter Tab --}}
    <div class="space-y-2.5">
        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari kode WK-..., nama pembeli, atau no WA..."
            class="input input-bordered w-full bg-base-100 rounded-xl shadow-xs"
        />

        <div class="flex gap-1.5 overflow-x-auto pb-1 no-scrollbar">
            @php
                $tabs = [
                    'active' => 'Semua Aktif',
                    'waiting_verification' => 'Cek Bayar',
                    'confirmed' => 'Diterima',
                    'packing' => 'Dikemas',
                    'ready_for_pickup' => 'Siap Diambil',
                    'completed' => 'Selesai',
                    'cancelled' => 'Dibatalkan',
                ];
            @endphp

            @foreach ($tabs as $key => $label)
                <button
                    type="button"
                    wire:click="setFilter('{{ $key }}')"
                    class="btn btn-xs rounded-full shrink-0 {{ $statusFilter === $key ? 'btn-neutral' : 'bg-base-100 border-base-300' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- Daftar Kartu Pesanan --}}
    <div class="space-y-3">
        @forelse ($orders as $order)
            @php
                $waCustomer = preg_replace('/^0/', '62', $order->customer_phone);
                $waPackingMsg = urlencode("Halo Kak {$order->customer_name}, pesanan Anda di *{$storeSetting->store_name}* (*{$order->order_code}*) sedang kami siapkan.");
                $waReadyMsg = urlencode("Halo Kak {$order->customer_name}, pesanan Anda di *{$storeSetting->store_name}* dengan kode *{$order->order_code}* sudah selesai dikemas dan *SIAP DIAMBIL* di warung. Terima kasih!");

                $isActiveOrder = ! in_array($order->order_status, ['completed', 'cancelled'], true);
                $orderCreatedWib = $order->created_at->timezone('Asia/Jakarta');
                $isFromPreviousDay = $orderCreatedWib->lt($nowWib->copy()->startOfDay());
                $isPastCloseToday = $orderCreatedWib->isSameDay($nowWib)
                    && ! str_starts_with($order->pickup_time_slot, 'Besok')
                    && $nowWib->format('H:i') > $storeSetting->close_time;
                $isNoShow = $isActiveOrder && ($isFromPreviousDay || $isPastCloseToday);

                $canComplete = $order->payment_method === 'cod' || $order->payment_status === 'paid';
            @endphp

            <div wire:key="admin-ord-{{ $order->id }}" class="bg-base-100 p-4 rounded-2xl shadow-xs border {{ $isNoShow ? 'border-error/60' : 'border-base-200' }} space-y-3">
                @if ($isNoShow)
                    <div class="px-3 py-1.5 rounded-xl bg-error/10 border border-error/30 text-[11px] text-error font-semibold">
                        ⏰ Lewat Jadwal Ambil (No-Show) — Hubungi pembeli atau batalkan agar stok kembali ke rak.
                    </div>
                @endif

                <div class="flex items-start justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-extrabold text-sm text-primary">{{ $order->order_code }}</span>
                            <span class="badge badge-xs uppercase font-bold">{{ $order->payment_method }}</span>

                            @if ($order->payment_status === 'paid')
                                <span class="badge badge-xs badge-success font-semibold">Lunas</span>
                            @elseif ($order->payment_status === 'waiting_verification')
                                <span class="badge badge-xs badge-warning font-semibold">Cek Bukti Bayar</span>
                            @elseif ($order->payment_status === 'unpaid')
                                <span class="badge badge-xs badge-ghost">Belum Bayar</span>
                            @endif
                        </div>
                        <p class="font-bold text-sm mt-1">{{ $order->customer_name }} · <span class="font-normal text-base-content/70">{{ $order->customer_phone }}</span></p>
                        <p class="text-xs text-base-content/60">Ambil: <strong>{{ $order->pickup_time_slot }}</strong> · {{ $order->created_at->diffForHumans() }}</p>
                    </div>

                    <span class="badge badge-sm badge-outline font-semibold uppercase shrink-0">
                        {{ str_replace('_', ' ', $order->order_status) }}
                    </span>
                </div>

                <div class="bg-base-200/50 rounded-xl p-3 space-y-1.5 text-xs">
                    @foreach ($order->items as $item)
                        <div class="flex justify-between gap-2">
                            <span><strong>{{ $item->qty }}x</strong> {{ $item->product_name_snapshot }} ({{ $item->unit_name_snapshot }})</span>
                            <span class="font-semibold shrink-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach

                    @if ($order->notes)
                        <p class="pt-1.5 border-t border-base-300 text-warning-content font-medium">
                            Catatan: {{ $order->notes }}
                        </p>
                    @endif

                    <div class="pt-1.5 border-t border-base-300 flex justify-between font-bold text-sm">
                        <span>Total</span>
                        <span class="text-primary">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                    </div>
                </div>

                @if ($isActiveOrder)
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @if ($order->payment_proof_path)
                            <button
                                type="button"
                                wire:click="inspectProof({{ $order->id }})"
                                class="btn btn-xs btn-warning font-bold rounded-lg"
                            >
                                🖼️ Lihat Bukti Bayar
                            </button>
                        @elseif (in_array($order->payment_method, ['transfer', 'qris'], true) && $order->payment_status !== 'paid')
                            <button
                                type="button"
                                wire:click="verifyPayment({{ $order->id }})"
                                wire:confirm="Tandai pesanan ini sudah dibayar lunas?"
                                class="btn btn-xs btn-outline btn-success rounded-lg"
                            >
                                ✓ Tandai Lunas
                            </button>
                        @endif

                        @if (in_array($order->order_status, ['pending', 'confirmed'], true))
                            <button
                                type="button"
                                wire:click="updateOrderStatus({{ $order->id }}, 'packing')"
                                class="btn btn-xs btn-info text-info-content rounded-lg font-semibold"
                            >
                                📦 Mulai Kemas
                            </button>
                        @endif

                        @if ($order->order_status === 'packing')
                            <a
                                href="https://wa.me/{{ $waCustomer }}?text={{ $waPackingMsg }}"
                                target="_blank"
                                rel="noopener"
                                class="btn btn-xs btn-ghost border-base-300 rounded-lg"
                            >
                                💬 Chat WA
                            </a>
                        @endif

                        @if (in_array($order->order_status, ['confirmed', 'packing'], true))
                            <button
                                type="button"
                                wire:click="updateOrderStatus({{ $order->id }}, 'ready_for_pickup')"
                                class="btn btn-xs btn-primary rounded-lg font-semibold"
                            >
                                ✅ Siap Diambil
                            </button>
                        @endif

                        @if ($order->order_status === 'ready_for_pickup')
                            <a
                                href="https://wa.me/{{ $waCustomer }}?text={{ $waReadyMsg }}"
                                target="_blank"
                                rel="noopener"
                                class="btn btn-xs btn-outline btn-success rounded-lg font-semibold"
                            >
                                💬 Kabari WA Pembeli
                            </a>

                            <button
                                type="button"
                                wire:click="updateOrderStatus({{ $order->id }}, 'completed')"
                                @disabled(! $canComplete)
                                title="{{ $canComplete ? 'Selesaikan pesanan' : 'Konfirmasi pembayaran Lunas terlebih dahulu' }}"
                                class="btn btn-xs btn-success text-success-content rounded-lg font-bold"
                            >
                                🎉 Selesai Diambil
                            </button>
                        @endif

                        <button
                            type="button"
                            wire:click="cancelOrder({{ $order->id }})"
                            wire:confirm="Yakin batalkan pesanan {{ $order->order_code }}? Stok barang akan dikembalikan otomatis."
                            class="btn btn-xs btn-ghost text-error ml-auto"
                        >
                            Batalkan
                        </button>
                    </div>

                    @if ($order->order_status === 'ready_for_pickup' && ! $canComplete)
                        <p class="text-[11px] text-warning font-medium">
                            * Tombol "Selesai Diambil" terkunci karena pembayaran {{ strtoupper($order->payment_method) }} belum ditandai Lunas.
                        </p>
                    @endif
                @endif
            </div>
        @empty
            <div class="bg-base-100 rounded-2xl p-8 text-center shadow-xs">
                <p class="text-3xl mb-2">📭</p>
                <p class="font-semibold text-sm">Tidak ada pesanan pada filter ini</p>
            </div>
        @endforelse
    </div>

    {{-- Modal Pratinjau Bukti Pembayaran (Dengan Backdrop Lock) --}}
    @if ($inspectingOrder)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="bg-base-100 w-full max-w-md rounded-2xl shadow-2xl overflow-hidden">
                <div class="px-4 py-3 border-b border-base-200 flex items-center justify-between">
                    <h3 class="font-bold text-sm">Bukti Bayar · {{ $inspectingOrder->order_code }}</h3>
                    <button type="button" wire:click="closeProof" class="btn btn-xs btn-circle btn-ghost">✕</button>
                </div>

                <div class="p-4 space-y-3">
                    <div class="flex justify-between text-xs bg-base-200/70 p-2.5 rounded-xl">
                        <span>Total Tagihan:</span>
                        <strong class="text-primary text-sm">Rp {{ number_format($inspectingOrder->total_amount, 0, ',', '.') }}</strong>
                    </div>

                    @if ($inspectingOrder->payment_proof_path)
                        @php $proofUrl = '/storage/' . ltrim($inspectingOrder->payment_proof_path, '/'); @endphp
                        <div class="space-y-1.5">
                            <img
                                src="{{ $proofUrl }}"
                                alt="Bukti Pembayaran"
                                class="w-full max-h-80 object-contain rounded-xl border border-base-300 bg-base-200"
                            >
                            <div class="text-right">
                                <a href="{{ $proofUrl }}" target="_blank" rel="noopener" class="text-[11px] text-primary font-semibold link link-hover">
                                    Buka ukuran penuh di tab baru ↗
                                </a>
                            </div>
                        </div>
                    @else
                        <p class="text-xs text-error text-center py-4">File gambar bukti pembayaran tidak ditemukan.</p>
                    @endif

                    <div class="flex gap-2 pt-1">
                        <button
                            type="button"
                            wire:click="verifyPayment({{ $inspectingOrder->id }})"
                            class="btn btn-success btn-sm flex-1 text-success-content font-bold rounded-xl"
                        >
                            ✓ Terima & Tandai Lunas
                        </button>
                        <button
                            type="button"
                            wire:click="closeProof"
                            class="btn btn-ghost btn-sm rounded-xl"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>