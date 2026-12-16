@php
    $statusMap = [
        'pending' => ['Menunggu bayar', 'bg-warning/20 text-warning-content'],
        'confirmed' => ['Perlu dikemas', 'bg-accent/12 text-primary'],
        'packing' => ['Dikemas', 'bg-info/12 text-info'],
        'ready_for_pickup' => ['Siap diambil', 'bg-primary text-primary-content'],
        'completed' => ['Selesai', 'bg-base-200 text-base-content/70'],
        'cancelled' => ['Dibatalkan', 'bg-error/10 text-error'],
    ];
    $payLabels = ['cod' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer'];
    $isActiveTab = $statusFilter === 'active';
@endphp

<div wire:poll.15s class="space-y-3" x-data="{ stage: 'semua' }">
    {{-- Pemantau pesanan baru: elemen baru setiap kali jumlahnya berubah --}}
    <span wire:key="watch-{{ $activeCount }}" x-init="warungWatchOrders({{ $activeCount }})" class="hidden"></span>

    {{-- Ringkasan hari ini --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="shop-card">
            <p class="text-xs text-base-content/55">Pesanan aktif</p>
            <p class="mt-1 text-2xl font-extrabold">{{ $activeCount }}</p>
        </div>
        <div class="shop-card {{ $waitingPaymentCount > 0 ? '!border-info bg-info/8' : '' }}">
            <p class="text-xs text-base-content/55">Bukti bayar perlu dicek</p>
            <p class="mt-1 text-2xl font-extrabold {{ $waitingPaymentCount > 0 ? 'text-info' : '' }}">{{ $waitingPaymentCount }}</p>
        </div>
        <div class="shop-card">
            <p class="text-xs text-base-content/55">Omzet lunas hari ini</p>
            <p class="mt-1 text-lg font-extrabold leading-8 text-primary">Rp{{ number_format($todayRevenue, 0, ',', '.') }}</p>
        </div>
        <a href="{{ route('admin.products', ['filter' => 'low_stock']) }}" wire:navigate class="shop-card transition active:scale-[0.98] {{ $lowStockCount > 0 ? '!border-warning bg-warning/10' : '' }}">
            <p class="flex items-center justify-between text-xs text-base-content/55">Stok menipis <x-shop.icon name="chevron" class="size-3.5" /></p>
            <p class="mt-1 text-2xl font-extrabold">{{ $lowStockCount }}</p>
        </a>
    </div>

    {{-- Pencarian & filter --}}
    <div class="admin-toolbar space-y-2 lg:flex lg:flex-wrap lg:items-center lg:justify-between lg:gap-x-3 lg:gap-y-2 lg:space-y-0">
        <label class="flex h-11 items-center gap-2.5 rounded-full border border-base-300 bg-base-100 px-4 focus-within:border-accent lg:order-2 lg:h-10 lg:w-96 lg:rounded-lg">
            <span class="sr-only">Cari pesanan</span>
            <x-shop.icon name="search" class="text-base-content/50" />
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Kode nota, nama, atau nomor WA" class="min-w-0 flex-1 bg-transparent text-base outline-none">
        </label>

        <div class="no-scrollbar flex gap-2 overflow-x-auto lg:order-1">
            @foreach (['active' => 'Aktif', 'completed' => 'Selesai', 'cancelled' => 'Dibatalkan', 'all' => 'Semua'] as $key => $label)
                <button type="button" wire:click="$set('statusFilter', '{{ $key }}')" x-on:click="stage = 'semua'" class="shop-chip {{ $statusFilter === $key ? 'shop-chip-active' : '' }}">
                    {{ $label }}
                    @if ($key === 'active') <span class="tabular-nums">{{ $activeCount }}</span> @endif
                </button>
            @endforeach
        </div>

        @if ($isActiveTab && $orders->isNotEmpty())
            <div class="no-scrollbar flex gap-1 overflow-x-auto text-[13px] font-semibold lg:order-3 lg:w-full lg:border-b lg:border-base-300">
                @foreach (['semua' => 'Semua tahap', 'bayar' => 'Cek pembayaran', 'kemas' => 'Perlu dikemas', 'siap' => 'Siap diambil'] as $key => $label)
                    <button type="button" x-on:click="stage = '{{ $key }}'" class="shrink-0 cursor-pointer border-b-2 px-2 py-1.5" :class="stage === '{{ $key }}' ? 'border-accent text-primary' : 'border-transparent text-base-content/55'">
                        {{ $label }}
                        @if ($key !== 'semua')
                            <span class="tabular-nums">{{ $orders->filter(fn ($o) => match ($key) {
                                'bayar' => $o->order_status === 'pending',
                                'kemas' => in_array($o->order_status, ['confirmed', 'packing'], true),
                                default => $o->order_status === 'ready_for_pickup',
                            })->count() }}</span>
                        @endif
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Daftar pesanan --}}
    <div class="grid grid-cols-1 items-start gap-3 lg:grid-cols-2 xl:hidden">
        @forelse ($orders as $order)
            @php
                $waCust = preg_replace('/^0/', '62', preg_replace('/\D+/', '', $order->customer_phone));
                [$statusLabel, $statusTone] = $statusMap[$order->order_status] ?? [$order->order_status, 'bg-base-200'];
                if ($order->order_status === 'pending' && $order->payment_status === 'waiting_verification') { [$statusLabel, $statusTone] = ['Cek bukti bayar', 'bg-info/12 text-info']; }
                $stageKey = match ($order->order_status) {
                    'pending' => 'bayar',
                    'confirmed', 'packing' => 'kemas',
                    'ready_for_pickup' => 'siap',
                    default => 'lain',
                };
                $closed = in_array($order->order_status, ['completed', 'cancelled'], true);
            @endphp

            <article
                wire:key="ord-{{ $order->id }}"
                @if ($isActiveTab) x-show="stage === 'semua' || stage === '{{ $stageKey }}'" @endif
                class="shop-card"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="shop-pill {{ $statusTone }}">{{ $statusLabel }}</span>
                    <span class="truncate text-xs text-base-content/55">{{ $order->order_code }}, masuk {{ $order->created_at->timezone('Asia/Jakarta')->format('H:i') }}</span>
                </div>

                <x-admin.order-flags :order="$order" class="mt-2" />

                <div class="mt-3 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate text-base font-extrabold">{{ $order->customer_name }}</p>
                        <a href="https://wa.me/{{ $waCust }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 py-0.5 text-[13px] text-base-content/60">
                            <x-shop.icon name="chat" class="size-3.5" /> {{ $order->customer_phone }}
                        </a>
                    </div>
                    <div class="shrink-0 text-right">
                        <p class="text-base font-extrabold">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</p>
                        <p class="text-xs font-semibold {{ $order->payment_status === 'paid' ? 'text-primary' : ($order->payment_status === 'waiting_verification' ? 'text-info' : 'text-base-content/55') }}">
                            {{ $payLabels[$order->payment_method] ?? $order->payment_method }},
                            {{ ['paid' => 'lunas', 'waiting_verification' => 'cek bukti', 'unpaid' => 'belum bayar', 'cancelled' => 'batal'][$order->payment_status] ?? $order->payment_status }}
                        </p>
                    </div>
                </div>

                <p class="mt-2 flex items-center gap-2 rounded-xl bg-base-200 px-3 py-2 text-[13px]">
                    <x-shop.icon name="clock" class="size-4" />
                    <span>Ambil: <strong>{{ $order->pickup_time_slot }}</strong></span>
                </p>

                <ul class="mt-2 divide-y divide-base-300 text-[13px]">
                    @foreach ($order->items as $item)
                        <li class="flex justify-between gap-3 py-2">
                            <span class="min-w-0"><strong>{{ $item->qty }} ×</strong> {{ $item->product_name_snapshot }} <span class="text-base-content/55">{{ $item->unit_name_snapshot }}</span></span>
                            <span class="shrink-0 text-base-content/70">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>

                @if ($order->notes)
                    <p class="mt-2 break-words rounded-xl bg-warning/15 px-3 py-2 text-[13px] font-medium text-warning-content">Catatan: {{ $order->notes }}</p>
                @endif

                @if (! $closed && $order->payment_proof_path)
                    <button type="button" data-zoom="{{ route('orders.payment-proof', ['order' => $order->order_code]) }}" data-zoom-title="Bukti bayar {{ $order->order_code }}" class="shop-btn shop-btn-quiet mt-3 w-full">
                        <x-shop.icon name="image" /> Lihat bukti bayar
                    </button>
                @endif

                <x-admin.order-actions :order="$order" :store-name="$storeSetting->store_name" class="mt-2" />
            </article>
        @empty
            <x-admin.empty icon="receipt" title="Belum ada pesanan di sini" text="Pesanan baru muncul otomatis setiap 15 detik." />
        @endforelse
    </div>

    {{-- Desktop: tabel antrean --}}
    <div class="hidden xl:block">
        @if ($orders->isEmpty())
            <x-admin.empty icon="receipt" title="Belum ada pesanan di sini" text="Pesanan baru muncul otomatis setiap 15 detik." />
        @else
            <div class="admin-panel">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Nota</th>
                            <th>Pembeli</th>
                            <th>Barang</th>
                            <th>Jam ambil</th>
                            <th class="!text-right">Total</th>
                            <th class="!text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php
                                $waCust = preg_replace('/^0/', '62', preg_replace('/\D+/', '', $order->customer_phone));
                                [$statusLabel, $statusTone] = $statusMap[$order->order_status] ?? [$order->order_status, 'bg-base-200'];
                if ($order->order_status === 'pending' && $order->payment_status === 'waiting_verification') { [$statusLabel, $statusTone] = ['Cek bukti bayar', 'bg-info/12 text-info']; }
                                $stageKey = match ($order->order_status) {
                                    'pending' => 'bayar',
                                    'confirmed', 'packing' => 'kemas',
                                    'ready_for_pickup' => 'siap',
                                    default => 'lain',
                                };
                                $closed = in_array($order->order_status, ['completed', 'cancelled'], true);
                            @endphp
                            <tr wire:key="row-{{ $order->id }}" @if ($isActiveTab) x-show="stage === 'semua' || stage === '{{ $stageKey }}'" @endif>
                                <td class="whitespace-nowrap">
                                    <span class="shop-pill {{ $statusTone }}">{{ $statusLabel }}</span>
                                    <x-admin.order-flags :order="$order" class="mt-1.5" />
                                    <p class="mt-1.5 font-bold">{{ $order->order_code }}</p>
                                    <p class="text-xs text-base-content/55">Masuk {{ $order->created_at->timezone('Asia/Jakarta')->format('d M, H:i') }}</p>
                                </td>
                                <td>
                                    <p class="font-bold">{{ $order->customer_name }}</p>
                                    <a href="https://wa.me/{{ $waCust }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs text-base-content/60 hover:text-primary">
                                        <x-shop.icon name="chat" class="size-3.5" /> {{ $order->customer_phone }}
                                    </a>
                                </td>
                                <td class="min-w-48">
                                    <ul class="space-y-0.5">
                                        @foreach ($order->items as $item)
                                            <li><strong>{{ $item->qty }} ×</strong> {{ $item->product_name_snapshot }} <span class="text-base-content/55">{{ $item->unit_name_snapshot }}</span></li>
                                        @endforeach
                                    </ul>
                                    @if ($order->notes)
                                        <p class="mt-1.5 rounded-md bg-warning/15 px-2 py-1 text-xs font-medium text-warning-content [overflow-wrap:anywhere]">Catatan: {{ $order->notes }}</p>
                                    @endif
                                </td>
                                <td class="max-w-36">{{ $order->pickup_time_slot }}</td>
                                <td class="whitespace-nowrap text-right">
                                    <p class="text-sm font-extrabold">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</p>
                                    <p class="text-xs font-semibold {{ $order->payment_status === 'paid' ? 'text-primary' : ($order->payment_status === 'waiting_verification' ? 'text-info' : 'text-base-content/55') }}">
                                        {{ $payLabels[$order->payment_method] ?? $order->payment_method }},
                                        {{ ['paid' => 'lunas', 'waiting_verification' => 'cek bukti', 'unpaid' => 'belum bayar', 'cancelled' => 'batal'][$order->payment_status] ?? $order->payment_status }}
                                    </p>
                                    @if ($order->payment_proof_path)
                                        <button type="button" data-zoom="{{ route('orders.payment-proof', ['order' => $order->order_code]) }}" data-zoom-title="Bukti bayar {{ $order->order_code }}" class="mt-1 cursor-pointer text-xs font-bold text-info hover:underline">Lihat bukti</button>
                                    @endif
                                </td>
                                <td>
                                    <x-admin.order-actions :order="$order" :store-name="$storeSetting->store_name" table />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($showConfirmModal)
        <x-admin.modal :title="$confirmTitle" close="$set('showConfirmModal', false)">
            <p class="text-[13px] leading-relaxed text-base-content/75">{{ $confirmMessage }}</p>
            @if ($confirmHighlight !== '')
                <p class="mt-3 rounded-xl bg-base-200 p-3 text-[13px] font-bold">{{ $confirmHighlight }}</p>
            @endif

            <x-slot:footer>
                <button type="button" wire:click="$set('showConfirmModal', false)" class="shop-btn shop-btn-quiet flex-1">Batal</button>
                <button type="button" wire:click="executeConfirmedAction" wire:loading.attr="disabled" class="shop-btn flex-1 {{ str_contains($confirmBtnClass, 'error') ? 'bg-error text-error-content' : 'shop-btn-primary' }}">
                    {{ $confirmBtnLabel }}
                </button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>