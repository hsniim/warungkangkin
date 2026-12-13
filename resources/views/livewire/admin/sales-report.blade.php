<div class="space-y-4 pb-6">
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-bold text-lg">Laporan & Bukti Penjualan</h1>
            <p class="text-xs text-base-content/60">Rekap omzet & arsip bukti transaksi pesanan selesai diambil</p>
        </div>

        <button type="button" wire:click="exportCsv" class="btn btn-sm btn-outline btn-primary rounded-xl font-bold">
            📥 Unduh Bukti CSV
        </button>
    </div>

    {{-- Filter Periode & Metode Pembayaran --}}
    <div class="flex flex-col sm:flex-row gap-2">
        <div class="join bg-base-100 p-1 rounded-xl border border-base-200">
            <button type="button" wire:click="$set('period', 'today')" class="btn btn-xs join-item rounded-lg {{ $period === 'today' ? 'btn-primary' : 'btn-ghost' }}">
                Hari Ini
            </button>
            <button type="button" wire:click="$set('period', '7days')" class="btn btn-xs join-item rounded-lg {{ $period === '7days' ? 'btn-primary' : 'btn-ghost' }}">
                7 Hari
            </button>
            <button type="button" wire:click="$set('period', '30days')" class="btn btn-xs join-item rounded-lg {{ $period === '30days' ? 'btn-primary' : 'btn-ghost' }}">
                30 Hari
            </button>
            <button type="button" wire:click="$set('period', 'all')" class="btn btn-xs join-item rounded-lg {{ $period === 'all' ? 'btn-primary' : 'btn-ghost' }}">
                Semua
            </button>
        </div>

        <select wire:model.live="paymentFilter" class="select select-bordered select-sm bg-base-100 rounded-xl">
            <option value="all">Semua Metode Bayar</option>
            <option value="cod">Tunai / COD</option>
            <option value="qris">QRIS</option>
            <option value="transfer">Transfer Bank</option>
        </select>

        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari kode nota / nama pembeli / no. WA..."
            class="input input-bordered input-sm flex-1 bg-base-100 rounded-xl"
        />
    </div>

    {{-- Ringkasan Angka --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
        <div class="bg-base-100 p-4 rounded-2xl border border-base-200 shadow-2xs">
            <p class="text-xs text-base-content/60">Total Omzet Selesai</p>
            <p class="text-2xl font-extrabold text-primary mt-1">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</p>
        </div>

        <div class="bg-base-100 p-4 rounded-2xl border border-base-200 shadow-2xs">
            <p class="text-xs text-base-content/60">Jumlah Transaksi Selesai</p>
            <p class="text-2xl font-extrabold text-base-content mt-1">{{ number_format($totalOrders, 0, ',', '.') }} Nota</p>
        </div>

        <div class="bg-base-100 p-4 rounded-2xl border border-base-200 shadow-2xs">
            <p class="text-xs text-base-content/60">Rata-Rata Nilai Belanja</p>
            <p class="text-xl font-extrabold text-success mt-1">Rp {{ number_format($averageOrder, 0, ',', '.') }}</p>
        </div>
    </div>

    {{-- Rincian per Metode Pembayaran --}}
    <div class="bg-base-100 p-4 rounded-2xl border border-base-200 shadow-2xs space-y-2.5">
        <h2 class="font-bold text-sm">Rincian Metode Pembayaran</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            @forelse ($paymentBreakdown as $pm)
                <div wire:key="pm-{{ $pm->payment_method }}" class="p-3 rounded-xl bg-base-200/70 flex items-center justify-between">
                    <div>
                        <p class="font-bold text-xs uppercase">{{ $pm->payment_method }}</p>
                        <p class="text-[11px] text-base-content/60">{{ $pm->total_orders }} transaksi</p>
                    </div>
                    <p class="font-extrabold text-sm text-primary">Rp {{ number_format($pm->revenue, 0, ',', '.') }}</p>
                </div>
            @empty
                <p class="text-xs text-base-content/60 col-span-3">Belum ada transaksi selesai pada periode ini.</p>
            @endforelse
        </div>
    </div>

    {{-- Log Detail Transaksi Lengkap (Sebagai Alat Bukti) --}}
    <div class="bg-base-100 p-4 rounded-2xl border border-base-200 shadow-2xs space-y-3">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-sm">Log Detail Transaksi Lengkap (Alat Bukti)</h2>
                <p class="text-[11px] text-base-content/60">Menampilkan waktu lengkap, identitas pembeli, rincian item, catatan, & bukti bayar</p>
            </div>
            <span class="badge badge-sm badge-ghost font-semibold">{{ $detailedTransactions->total() }} Nota</span>
        </div>

        <div class="space-y-3">
            @forelse ($detailedTransactions as $trx)
                <div wire:key="trx-log-{{ $trx->id }}" class="p-3.5 rounded-2xl bg-base-200/50 border border-base-300/80 space-y-2 text-xs">
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-base-300/70 pb-2">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-extrabold text-sm text-primary font-mono">{{ $trx->order_code }}</span>
                                <span class="badge badge-xs badge-outline uppercase font-bold">{{ $trx->payment_method }}</span>
                                <span class="badge badge-xs badge-success font-bold">{{ strtoupper($trx->payment_status) }}</span>
                            </div>
                            <p class="font-bold text-xs text-base-content mt-1">
                                👤 {{ $trx->customer_name }} · <span class="font-mono">{{ $trx->customer_phone }}</span>
                            </p>
                        </div>

                        <div class="text-right">
                            <p class="font-extrabold text-sm text-primary">Rp {{ number_format($trx->total_amount, 0, ',', '.') }}</p>
                            @if ($trx->payment_proof_path)
                                <button
                                    type="button"
                                    wire:click="$set('previewProofUrl', '/storage/{{ ltrim($trx->payment_proof_path, '/') }}')"
                                    class="btn btn-xs btn-outline btn-info rounded-lg mt-1"
                                >
                                    🖼️ Bukti Transfer
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Jejak Waktu Lengkap --}}
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-1 text-[11px] text-base-content/75">
                        <p>🕒 Pesan Masuk: <strong>{{ $trx->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB</strong></p>
                        <p>✅ Selesai Diambil: <strong>{{ $trx->updated_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB</strong></p>
                        <p>📦 Jadwal Ambil: <strong>{{ $trx->pickup_time_slot }}</strong></p>
                    </div>

                    {{-- Rincian Item --}}
                    <div class="bg-base-100 p-2.5 rounded-xl space-y-1">
                        @foreach ($trx->items as $item)
                            <div class="flex justify-between gap-2">
                                <span>
                                    <strong>{{ $item->qty }}x</strong> {{ $item->product_name_snapshot }}
                                    <span class="text-base-content/60">({{ $item->unit_name_snapshot }} @ Rp {{ number_format($item->unit_price, 0, ',', '.') }})</span>
                                </span>
                                <span class="font-semibold shrink-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endforeach

                        @if ($trx->notes)
                            <p class="text-[11px] text-warning-content bg-warning/20 px-2 py-1 rounded mt-1">
                                Catatan Pembeli: <strong>{{ $trx->notes }}</strong>
                            </p>
                        @endif
                    </div>
                </div>
            @empty
                <p class="text-xs text-base-content/60 text-center py-6">Tidak ada data transaksi pada filter ini.</p>
            @endforelse
        </div>

        <div class="pt-2">
            {{ $detailedTransactions->links() }}
        </div>
    </div>

    {{-- Top 10 Produk Terlaris --}}
    <div class="bg-base-100 p-4 rounded-2xl border border-base-200 shadow-2xs space-y-2.5">
        <h2 class="font-bold text-sm">10 Produk Terlaris</h2>

        <div class="divide-y divide-base-200 text-xs">
            @forelse ($topProducts as $idx => $item)
                <div wire:key="top-{{ $idx }}" class="py-2.5 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="badge badge-sm badge-ghost font-bold">{{ $idx + 1 }}</span>
                        <div class="truncate">
                            <p class="font-bold truncate">{{ $item->product_name_snapshot }}</p>
                            <p class="text-base-content/60">Terjual {{ number_format($item->total_qty, 0, ',', '.') }} {{ $item->unit_name_snapshot }}</p>
                        </div>
                    </div>
                    <span class="font-extrabold text-primary shrink-0">Rp {{ number_format($item->total_sales, 0, ',', '.') }}</span>
                </div>
            @empty
                <p class="text-xs text-base-content/60 py-4 text-center">Belum ada data penjualan barang.</p>
            @endforelse
        </div>
    </div>

    {{-- Modal Lightbox Bukti Transfer --}}
    @if ($previewProofUrl)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4" wire:click="$set('previewProofUrl', null)">
            <div class="bg-base-100 p-4 rounded-2xl max-w-md w-full space-y-3" wire:click.stop>
                <div class="flex justify-between items-center">
                    <h3 class="font-bold text-sm">Arsip Bukti Transfer Pembeli</h3>
                    <button type="button" wire:click="$set('previewProofUrl', null)" class="btn btn-xs btn-circle btn-ghost">✕</button>
                </div>
                <img src="{{ $previewProofUrl }}" alt="Bukti Bayar" class="w-full max-h-[70vh] object-contain rounded-xl border border-base-300">
            </div>
        </div>
    @endif
</div>