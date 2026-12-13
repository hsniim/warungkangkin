<div wire:poll.15s class="space-y-4">
    {{-- Status Warung & Ringkasan Hari Ini --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="font-bold text-lg">Antrean Pesanan</h1>
                @if ($storeSetting->is_manually_closed)
                    <span class="badge badge-error badge-sm font-bold">TUTUP SEMENTARA</span>
                @else
                    <span class="badge badge-success badge-sm font-bold">BUKA</span>
                @endif
            </div>
            <p class="text-xs text-base-content/60">Otomatis diperbarui setiap 15 detik</p>
        </div>

        <button
            type="button"
            wire:click="askToggleManualClosed"
            class="btn btn-sm rounded-xl {{ $storeSetting->is_manually_closed ? 'btn-success text-success-content' : 'btn-outline btn-error' }}"
        >
            {{ $storeSetting->is_manually_closed ? '🔓 Buka Warung Sekarang' : '🔒 Tutup Sementara' }}
        </button>
    </div>

    {{-- Kartu Statistik Cepat --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
        <div class="bg-base-100 p-3.5 rounded-2xl border border-base-200 shadow-2xs">
            <p class="text-xs text-base-content/60">Pesanan Aktif</p>
            <p class="text-2xl font-extrabold text-primary mt-0.5">{{ $activeCount }}</p>
        </div>

        <div class="bg-base-100 p-3.5 rounded-2xl border border-base-200 shadow-2xs">
            <p class="text-xs text-base-content/60">Cek Bukti Bayar</p>
            <p class="text-2xl font-extrabold text-info mt-0.5">{{ $waitingPaymentCount }}</p>
        </div>

        <div class="bg-base-100 p-3.5 rounded-2xl border border-base-200 shadow-2xs">
            <p class="text-xs text-base-content/60">Omzet Lunas Hari Ini</p>
            <p class="text-lg font-extrabold text-success mt-1">Rp {{ number_format($todayRevenue, 0, ',', '.') }}</p>
        </div>

        <a href="{{ route('admin.products', ['filter' => 'low_stock']) }}" wire:navigate class="bg-base-100 p-3.5 rounded-2xl border border-base-200 shadow-2xs hover:border-warning transition">
            <p class="text-xs text-base-content/60">Stok Menipis</p>
            <p class="text-2xl font-extrabold {{ $lowStockCount > 0 ? 'text-warning' : 'text-base-content' }} mt-0.5">
                {{ $lowStockCount }}
            </p>
        </a>
    </div>

    {{-- Filter Tab & Pencarian --}}
    <div class="flex flex-col sm:flex-row gap-2">
        <div class="join bg-base-100 p-1 rounded-xl border border-base-200">
            <button type="button" wire:click="$set('statusFilter', 'active')" class="btn btn-xs join-item rounded-lg {{ $statusFilter === 'active' ? 'btn-primary' : 'btn-ghost' }}">
                Aktif ({{ $activeCount }})
            </button>
            <button type="button" wire:click="$set('statusFilter', 'completed')" class="btn btn-xs join-item rounded-lg {{ $statusFilter === 'completed' ? 'btn-primary' : 'btn-ghost' }}">
                Selesai
            </button>
            <button type="button" wire:click="$set('statusFilter', 'cancelled')" class="btn btn-xs join-item rounded-lg {{ $statusFilter === 'cancelled' ? 'btn-primary' : 'btn-ghost' }}">
                Dibatalkan
            </button>
            <button type="button" wire:click="$set('statusFilter', 'all')" class="btn btn-xs join-item rounded-lg {{ $statusFilter === 'all' ? 'btn-primary' : 'btn-ghost' }}">
                Semua
            </button>
        </div>

        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari kode nota / nama / nomor WA..."
            class="input input-bordered input-sm flex-1 bg-base-100 rounded-xl"
        />
    </div>

    {{-- Daftar Kartu Pesanan --}}
    <div class="space-y-3">
        @forelse ($orders as $order)
            @php
                $waCust = preg_replace('/^0/', '62', preg_replace('/\D+/', '', $order->customer_phone));
                $waReadyMsg = urlencode("Halo Kak *{$order->customer_name}*, pesanan Anda di *{$storeSetting->store_name}* dengan kode nota *{$order->order_code}* sudah *SIAP DIAMBIL* di warung. Terima kasih!");
            @endphp

            <div wire:key="ord-{{ $order->id }}" class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-extrabold text-sm text-primary">{{ $order->order_code }}</span>
                            <span class="badge badge-xs badge-outline uppercase font-bold">{{ $order->payment_method }}</span>
                            @if ($order->payment_status === 'paid')
                                <span class="badge badge-xs badge-success font-bold">LUNAS</span>
                            @elseif ($order->payment_status === 'waiting_verification')
                                <span class="badge badge-xs badge-info font-bold">CEK BUKTI</span>
                            @elseif ($order->payment_status === 'unpaid')
                                <span class="badge badge-xs badge-warning font-bold">BELUM BAYAR</span>
                            @endif
                        </div>
                        <p class="font-bold text-sm mt-1">{{ $order->customer_name }} <span class="font-normal text-xs text-base-content/60">({{ $order->customer_phone }})</span></p>
                        <p class="text-xs text-base-content/70">Ambil: <strong>{{ $order->pickup_time_slot }}</strong> · Masuk {{ $order->created_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</p>
                    </div>

                    <div class="text-right">
                        <span class="badge badge-sm font-bold {{ $order->order_status === 'ready_for_pickup' ? 'badge-success' : ($order->order_status === 'cancelled' ? 'badge-error' : 'badge-ghost') }}">
                            {{ strtoupper(str_replace('_', ' ', $order->order_status)) }}
                        </span>
                        <p class="font-extrabold text-base text-primary mt-1">
                            Rp {{ number_format($order->total_amount, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                {{-- Daftar Item --}}
                <div class="bg-base-200/60 p-3 rounded-xl space-y-1 text-xs">
                    @foreach ($order->items as $item)
                        <div class="flex justify-between">
                            <span><strong>{{ $item->qty }}x</strong> {{ $item->product_name_snapshot }} ({{ $item->unit_name_snapshot }})</span>
                            <span class="font-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                    @if ($order->notes)
                        <p class="text-warning-content bg-warning/20 px-2 py-1 rounded mt-1">Catatan: {{ $order->notes }}</p>
                    @endif
                </div>

                {{-- Tombol Aksi Admin (Semua Aksi Vital Melalui Modal Konfirmasi Tengah Layar) --}}
                @if (! in_array($order->order_status, ['completed', 'cancelled'], true))
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @if ($order->payment_proof_path)
                            <button
                                type="button"
                                wire:click="$set('previewProofUrl', '/storage/{{ ltrim($order->payment_proof_path, '/') }}')"
                                class="btn btn-xs btn-outline btn-info rounded-lg"
                            >
                                🖼️ Lihat Bukti Bayar
                            </button>
                        @endif

                        @if ($order->payment_status !== 'paid' && in_array($order->payment_method, ['qris', 'transfer'], true))
                            <button
                                type="button"
                                wire:click="askVerifyPayment({{ $order->id }})"
                                class="btn btn-xs btn-info text-info-content rounded-lg font-bold"
                            >
                                ✓ Tandai Lunas
                            </button>
                        @endif

                        @if (in_array($order->order_status, ['confirmed', 'packing'], true))
                            <button
                                type="button"
                                wire:click="askUpdateOrderStatus({{ $order->id }}, 'ready_for_pickup')"
                                class="btn btn-xs btn-primary rounded-lg font-bold"
                            >
                                📦 Siap Diambil
                            </button>
                        @endif

                        @if ($order->order_status === 'ready_for_pickup')
                            <a
                                href="https://wa.me/{{ $waCust }}?text={{ $waReadyMsg }}"
                                target="_blank"
                                rel="noopener"
                                class="btn btn-xs btn-outline btn-success rounded-lg"
                            >
                                💬 Kabari WA
                            </a>
                            <button
                                type="button"
                                wire:click="askUpdateOrderStatus({{ $order->id }}, 'completed')"
                                class="btn btn-xs btn-success text-success-content rounded-lg font-bold"
                            >
                                ✅ Selesai Diambil
                            </button>
                        @endif

                        <button
                            type="button"
                            wire:click="askCancelOrder({{ $order->id }})"
                            class="btn btn-xs btn-ghost text-error ml-auto rounded-lg"
                        >
                            Batalkan
                        </button>
                    </div>
                @endif
            </div>
        @empty
            <div class="bg-base-100 rounded-2xl p-10 text-center shadow-xs space-y-2">
                <p class="text-3xl">📭</p>
                <p class="font-bold text-sm">Belum ada pesanan di kategori ini</p>
            </div>
        @endforelse
    </div>

    {{-- Modal Pratinjau Bukti Pembayaran --}}
    @if ($previewProofUrl)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" wire:click="$set('previewProofUrl', null)">
            <div class="bg-base-100 p-4 rounded-2xl max-w-md w-full space-y-3" wire:click.stop>
                <div class="flex justify-between items-center">
                    <h3 class="font-bold text-sm">Bukti Pembayaran Pembeli</h3>
                    <button type="button" wire:click="$set('previewProofUrl', null)" class="btn btn-xs btn-circle btn-ghost">✕</button>
                </div>
                <img src="{{ $previewProofUrl }}" alt="Bukti Bayar" class="w-full max-h-[70vh] object-contain rounded-xl border border-base-300">
            </div>
        </div>
    @endif

    {{-- Modal Konfirmasi Tengah Layar untuk Semua Aksi Vital Admin --}}
    @if ($showConfirmModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/65 p-4">
            <div class="bg-base-100 w-full max-w-sm rounded-2xl shadow-2xl p-5 space-y-3.5 text-center">
                <p class="text-3xl">🛡️</p>
                <h3 class="font-extrabold text-base">{{ $confirmTitle }}</h3>
                <p class="text-xs text-base-content/75 leading-relaxed">{{ $confirmMessage }}</p>

                @if ($confirmHighlight !== '')
                    <div class="p-2.5 rounded-xl bg-base-200/80 text-xs font-bold text-base-content">
                        {{ $confirmHighlight }}
                    </div>
                @endif

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button
                        type="button"
                        wire:click="$set('showConfirmModal', false)"
                        class="btn btn-ghost btn-sm rounded-xl"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="executeConfirmedAction"
                        wire:loading.attr="disabled"
                        class="btn btn-sm rounded-xl font-bold {{ $confirmBtnClass }}"
                    >
                        {{ $confirmBtnLabel }}
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>