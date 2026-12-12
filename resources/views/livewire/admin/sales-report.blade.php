<div class="space-y-4">
    {{-- Header & Export CSV --}}
    <div class="flex items-center justify-between gap-2">
        <div>
            <h1 class="font-bold text-lg">📊 Laporan Penjualan</h1>
            <p class="text-xs text-base-content/60">Rekap transaksi selesai & produk terlaris</p>
        </div>

        <button type="button" wire:click="exportCsv" class="btn btn-sm btn-outline btn-primary rounded-xl font-bold">
            ⬇️ Unduh CSV
        </button>
    </div>

    {{-- Filter Periode --}}
    <div class="bg-base-100 p-3.5 rounded-2xl shadow-xs border border-base-200 space-y-2.5">
        <div class="flex flex-wrap gap-1.5">
            @php
                $periods = [
                    'today' => 'Hari Ini',
                    'week' => '7 Hari',
                    'month' => 'Bulan Ini',
                    'year' => 'Tahun Ini',
                    'custom_month' => 'Pilih Bulan',
                ];
            @endphp

            @foreach ($periods as $key => $label)
                <button
                    type="button"
                    wire:click="setPeriod('{{ $key }}')"
                    class="btn btn-xs rounded-full {{ $period === $key ? 'btn-primary font-bold' : 'bg-base-200 border-0' }}"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @if ($period === 'custom_month')
            <div class="pt-1">
                <input type="month" wire:model.live="selectedMonth" class="input input-bordered input-sm rounded-xl" />
            </div>
        @elseif ($period === 'year')
            <div class="pt-1 flex items-center gap-2 text-xs">
                <span class="font-semibold">Tahun:</span>
                <select wire:model.live="selectedYear" class="select select-bordered select-sm rounded-xl">
                    @for ($y = (int) date('Y'); $y >= 2025; $y--)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endfor
                </select>
            </div>
        @endif

        <p class="text-xs font-semibold text-primary">Periode: {{ $range['label'] }}</p>
    </div>

    {{-- Ringkasan KPI Utama --}}
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
        <div class="bg-base-100 p-3.5 rounded-2xl border border-primary/30 shadow-xs">
            <p class="text-[11px] text-base-content/60">Total Omzet</p>
            <p class="text-base font-extrabold text-primary mt-0.5">Rp {{ number_format($summary['omzet'], 0, ',', '.') }}</p>
        </div>

        <div class="bg-base-100 p-3.5 rounded-2xl border border-base-200 shadow-xs">
            <p class="text-[11px] text-base-content/60">Transaksi Selesai</p>
            <p class="text-base font-extrabold mt-0.5">{{ $summary['count'] }} nota</p>
        </div>

        <div class="bg-base-100 p-3.5 rounded-2xl border border-base-200 shadow-xs">
            <p class="text-[11px] text-base-content/60">Rata-rata / Nota</p>
            <p class="text-base font-extrabold mt-0.5">Rp {{ number_format($summary['avg'], 0, ',', '.') }}</p>
        </div>

        <div class="bg-base-100 p-3.5 rounded-2xl border border-base-200 shadow-xs">
            <p class="text-[11px] text-base-content/60">Pesanan Batal</p>
            <p class="text-base font-extrabold text-error mt-0.5">{{ $summary['cancelled'] }} nota</p>
        </div>
    </div>

    {{-- Rincian Metode Pembayaran --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-2">
        <h2 class="font-bold text-sm">Rincian Pemasukan per Metode Bayar</h2>
        <div class="grid grid-cols-3 gap-2 text-xs">
            <div class="p-2.5 rounded-xl bg-base-200/70">
                <p class="text-base-content/60">💵 Tunai (COD)</p>
                <p class="font-extrabold text-sm mt-0.5">Rp {{ number_format($summary['cod'], 0, ',', '.') }}</p>
            </div>
            <div class="p-2.5 rounded-xl bg-base-200/70">
                <p class="text-base-content/60">📱 QRIS</p>
                <p class="font-extrabold text-sm mt-0.5">Rp {{ number_format($summary['qris'], 0, ',', '.') }}</p>
            </div>
            <div class="p-2.5 rounded-xl bg-base-200/70">
                <p class="text-base-content/60">🏦 Transfer Bank</p>
                <p class="font-extrabold text-sm mt-0.5">Rp {{ number_format($summary['transfer'], 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    {{-- Tabel Rincian per Tanggal / Bulan --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-2.5">
        <h2 class="font-bold text-sm">
            {{ $range['group_by'] === 'month' ? 'Rincian Omzet per Bulan' : 'Rincian Omzet per Tanggal' }}
        </h2>

        @if ($breakdown->isNotEmpty())
            <div class="divide-y divide-base-200 text-xs">
                @foreach ($breakdown as $row)
                    <div class="py-2 flex items-center justify-between">
                        <div>
                            <p class="font-bold">{{ $row['label'] }}</p>
                            <p class="text-base-content/60">{{ $row['count'] }} transaksi selesai</p>
                        </div>
                        <span class="font-extrabold text-sm text-primary">Rp {{ number_format($row['total'], 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-base-content/60 text-center py-4">Belum ada transaksi selesai pada periode ini.</p>
        @endif
    </div>

    {{-- Top 10 Produk Terlaris --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-2.5">
        <h2 class="font-bold text-sm">🏆 10 Produk Terlaris</h2>

        @if ($topProducts->isNotEmpty())
            <div class="divide-y divide-base-200 text-xs">
                @foreach ($topProducts as $idx => $item)
                    <div class="py-2 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold truncate">
                                <span class="text-primary mr-1">#{{ $idx + 1 }}</span>
                                {{ $item->product_name_snapshot }}
                            </p>
                            <p class="text-base-content/60">{{ $item->unit_name_snapshot }} · Terjual {{ number_format($item->total_qty, 0, ',', '.') }}x</p>
                        </div>
                        <span class="font-bold shrink-0">Rp {{ number_format($item->total_sales, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-base-content/60 text-center py-4">Belum ada data penjualan produk.</p>
        @endif
    </div>
</div>