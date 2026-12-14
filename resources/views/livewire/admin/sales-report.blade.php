@php
    $payLabels = ['cod' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer bank'];
    $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    $maxSales = (float) ($topProducts->max('total_sales') ?: 1);
@endphp

<div class="space-y-3">
    {{-- Filter --}}
    <div class="space-y-2 lg:flex lg:flex-wrap lg:items-center lg:gap-3 lg:space-y-0">
        <div class="no-scrollbar flex gap-2 overflow-x-auto">
            @foreach (['today' => 'Hari ini', '7days' => '7 hari', '30days' => '30 hari', 'all' => 'Semua waktu'] as $key => $label)
                <button type="button" wire:click="$set('period', '{{ $key }}')" class="shop-chip {{ $period === $key ? 'shop-chip-active' : '' }}">{{ $label }}</button>
            @endforeach
        </div>
        <div class="no-scrollbar flex gap-2 overflow-x-auto">
            @foreach (['all' => 'Semua metode'] + $payLabels as $key => $label)
                <button type="button" wire:click="$set('paymentFilter', '{{ $key }}')" class="shop-chip {{ $paymentFilter === $key ? 'shop-chip-active' : '' }}">{{ $label }}</button>
            @endforeach
        </div>
        <button type="button" wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv" class="shop-btn shop-btn-primary !hidden lg:!ml-auto lg:!inline-flex">
            <x-shop.icon name="download" class="size-4" /> Unduh CSV
        </button>
    </div>

    <div class="space-y-3" wire:loading.class="opacity-50" wire:target="period, paymentFilter, search">
        {{-- Ringkasan --}}
        <section class="rounded-2xl bg-primary p-5 text-primary-content lg:hidden">
            <p class="text-[13px] opacity-85">Omzet pesanan selesai</p>
            <p class="mt-1 text-3xl font-extrabold tracking-tight">{{ $rp($totalRevenue) }}</p>
            <div class="mt-4 grid grid-cols-2 gap-3 border-t border-white/25 pt-3">
                <div>
                    <p class="text-xs opacity-80">Transaksi</p>
                    <p class="text-base font-extrabold">{{ number_format($totalOrders, 0, ',', '.') }} nota</p>
                </div>
                <div>
                    <p class="text-xs opacity-80">Rata-rata belanja</p>
                    <p class="text-base font-extrabold">{{ $rp($averageOrder) }}</p>
                </div>
            </div>
        </section>

        <div class="hidden grid-cols-3 gap-3 lg:grid">
            <div class="shop-card !border-primary bg-primary !text-primary-content" style="background-color: var(--color-primary)">
                <p class="text-xs opacity-85">Omzet pesanan selesai</p>
                <p class="mt-1 text-2xl font-extrabold">{{ $rp($totalRevenue) }}</p>
            </div>
            <div class="shop-card">
                <p class="text-xs text-base-content/55">Transaksi</p>
                <p class="mt-1 text-2xl font-extrabold">{{ number_format($totalOrders, 0, ',', '.') }} nota</p>
            </div>
            <div class="shop-card">
                <p class="text-xs text-base-content/55">Rata-rata belanja</p>
                <p class="mt-1 text-2xl font-extrabold">{{ $rp($averageOrder) }}</p>
            </div>
        </div>

        <button type="button" wire:click="exportCsv" wire:loading.attr="disabled" wire:target="exportCsv" class="shop-btn shop-btn-outline w-full sm:w-auto lg:!hidden">
            <x-shop.icon name="download" /> Unduh CSV
        </button>

        <div class="grid grid-cols-1 items-start gap-3 lg:grid-cols-2">
            {{-- Metode bayar --}}
            <section class="shop-card">
                <h2 class="shop-title">Metode pembayaran</h2>
                <div class="mt-3 space-y-3">
                    @forelse ($paymentBreakdown as $pm)
                        <div wire:key="pm-{{ $pm->payment_method }}">
                            <div class="flex justify-between gap-3 text-[13px]">
                                <span class="font-bold">{{ $payLabels[$pm->payment_method] ?? $pm->payment_method }} <span class="font-normal text-base-content/55">{{ $pm->total_orders }} transaksi</span></span>
                                <span class="font-extrabold">{{ $rp($pm->revenue) }}</span>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-base-200">
                                <div class="h-full rounded-full bg-accent" style="width: {{ $totalRevenue > 0 ? round($pm->revenue / $totalRevenue * 100) : 0 }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-[13px] text-base-content/55">Belum ada transaksi selesai pada periode ini.</p>
                    @endforelse
                </div>
            </section>

            {{-- Produk terlaris --}}
            <section class="shop-card">
                <h2 class="shop-title">Produk terlaris</h2>
                <ol class="mt-3 space-y-3">
                    @forelse ($topProducts as $idx => $item)
                        <li wire:key="top-{{ $idx }}">
                            <div class="flex justify-between gap-3 text-[13px]">
                                <span class="min-w-0 truncate font-bold">{{ $idx + 1 }}. {{ $item->product_name_snapshot }}</span>
                                <span class="shrink-0 font-extrabold">{{ $rp($item->total_sales) }}</span>
                            </div>
                            <p class="text-xs text-base-content/55">{{ number_format($item->total_qty, 0, ',', '.') }} × {{ $item->unit_name_snapshot }}</p>
                            <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-base-200">
                                <div class="h-full rounded-full bg-accent" style="width: {{ round($item->total_sales / $maxSales * 100) }}%"></div>
                            </div>
                        </li>
                    @empty
                        <li class="text-[13px] text-base-content/55">Belum ada data penjualan.</li>
                    @endforelse
                </ol>
            </section>
        </div>

        {{-- Log transaksi (alat bukti) --}}
        <section class="space-y-3">
            <div class="flex items-baseline justify-between gap-3 px-1 pt-2">
                <h2 class="shop-title">Bukti transaksi</h2>
                <span class="text-xs text-base-content/55">{{ $detailedTransactions->total() }} nota</span>
            </div>

            <div class="admin-toolbar">
                <label class="flex h-11 items-center gap-2.5 rounded-full border border-base-300 bg-base-100 px-4 focus-within:border-accent lg:h-10 lg:max-w-md lg:rounded-lg">
                    <span class="sr-only">Cari transaksi</span>
                    <x-shop.icon name="search" class="text-base-content/50" />
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Kode nota, nama, atau nomor WA" class="min-w-0 flex-1 bg-transparent text-base outline-none">
                </label>
            </div>

            <div class="space-y-2 xl:hidden">
            @forelse ($detailedTransactions as $trx)
                <details wire:key="trx-log-{{ $trx->id }}" wire:ignore.self class="group rounded-2xl border border-base-300 bg-base-100">
                    <summary class="flex cursor-pointer list-none items-center gap-3 p-4">
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-bold">{{ $trx->customer_name }}</span>
                            <span class="block truncate text-xs text-base-content/55">{{ $trx->order_code }}, {{ $trx->updated_at->timezone('Asia/Jakarta')->format('d M, H:i') }}</span>
                        </span>
                        <span class="text-right">
                            <span class="block text-sm font-extrabold">{{ $rp($trx->total_amount) }}</span>
                            <span class="block text-xs text-base-content/55">{{ $payLabels[$trx->payment_method] ?? $trx->payment_method }}</span>
                        </span>
                        <x-shop.icon name="chevron" class="size-4 text-base-content/40 transition group-open:rotate-90" />
                    </summary>

                    <x-admin.trx-detail :trx="$trx" :rp="$rp" />
                </details>
            @empty
                <x-admin.empty icon="chart" title="Tidak ada transaksi" text="Ubah periode, metode bayar, atau kata kunci." />
            @endforelse
            </div>

            <div class="hidden xl:block">
                @if ($detailedTransactions->isEmpty())
                    <x-admin.empty icon="chart" title="Tidak ada transaksi" text="Ubah periode, metode bayar, atau kata kunci." />
                @else
                    <div class="admin-panel">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Kode nota</th>
                                    <th>Selesai diambil</th>
                                    <th>Pembeli</th>
                                    <th>Barang</th>
                                    <th>Metode</th>
                                    <th class="!text-right">Total</th>
                                    <th class="!text-right">Rincian</th>
                                </tr>
                            </thead>
                            @foreach ($detailedTransactions as $trx)
                                <tbody wire:key="trx-row-{{ $trx->id }}" x-data="{ open: false }">
                                    <tr>
                                        <td class="whitespace-nowrap font-bold">{{ $trx->order_code }}</td>
                                        <td class="whitespace-nowrap">{{ $trx->updated_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</td>
                                        <td>{{ $trx->customer_name }}</td>
                                        <td class="text-base-content/70">{{ $trx->items->map(fn ($i) => $i->qty . ' × ' . $i->product_name_snapshot)->implode(', ') }}</td>
                                        <td class="whitespace-nowrap">{{ $payLabels[$trx->payment_method] ?? $trx->payment_method }}</td>
                                        <td class="whitespace-nowrap text-right font-extrabold tabular-nums">{{ $rp($trx->total_amount) }}</td>
                                        <td class="text-right">
                                            <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" class="shop-btn shop-btn-quiet shop-btn-sm" x-text="open ? 'Tutup' : 'Lihat'">Lihat</button>
                                        </td>
                                    </tr>
                                    <tr x-cloak x-show="open">
                                        <td colspan="7" class="!p-0">
                                            <x-admin.trx-detail :trx="$trx" :rp="$rp" />
                                        </td>
                                    </tr>
                                </tbody>
                            @endforeach
                        </table>
                    </div>
                @endif
            </div>

            {{ $detailedTransactions->links('components.admin.pagination') }}
        </section>
    </div>

    @if ($previewProofUrl)
        <x-admin.modal title="Arsip bukti bayar" close="$set('previewProofUrl', null)">
            <img src="{{ $previewProofUrl }}" alt="Bukti bayar" class="mx-auto max-h-[65dvh] w-full object-contain">
        </x-admin.modal>
    @endif
</div>