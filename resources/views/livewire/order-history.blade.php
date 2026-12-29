@php
    $statusMap = [
        'pending' => ['Menunggu bayar', 'bg-warning/20 text-warning-content', 'aktif'],
        'confirmed' => ['Diterima', 'bg-accent/12 text-primary', 'aktif'],
        'packing' => ['Dikemas', 'bg-info/12 text-info', 'aktif'],
        'ready_for_pickup' => ['Siap diambil', 'bg-primary text-primary-content', 'aktif'],
        'completed' => ['Selesai', 'bg-base-200 text-base-content/70', 'selesai'],
        'cancelled' => ['Dibatalkan', 'bg-error/10 text-error', 'batal'],
    ];
@endphp

<div x-data="{ tab: 'semua' }">
    <header class="sticky top-0 z-30 border-b border-base-300 bg-base-100 md:static md:border-0 md:bg-transparent">
        <div class="mx-auto max-w-xl px-4 md:max-w-5xl md:pt-2 xl:max-w-7xl">
            <div class="flex h-14 items-center gap-2">
                <a href="{{ route('customer.account') }}" wire:navigate class="-ml-2 grid size-11 place-items-center rounded-full active:bg-base-200" aria-label="Kembali ke akun">
                    <x-shop.icon name="back" class="size-6" />
                </a>
                <h1 class="flex-1 text-lg font-extrabold md:text-xl">Riwayat pesanan</h1>
                <x-shop.top-actions class="-mr-2 md:hidden" />
            </div>

            @if ($orders->isNotEmpty())
                @php
                    $tabLabels = ['semua' => 'Semua', 'aktif' => 'Berjalan', 'selesai' => 'Selesai', 'batal' => 'Dibatalkan'];
                    $tabOptions = collect($tabLabels)->map(fn ($label, $key) => [
                        'label' => $label,
                        'click' => "tab = '" . $key . "'",
                        'activeExpr' => "tab === '" . $key . "'",
                        'default' => $key === 'semua',
                    ])->values();
                @endphp
                <div class="pb-3">
                    <x-shop.dropdown label="Status" title="Status pesanan" :options="$tabOptions" activeExpr="tab !== 'semua'" :summaryExpr="'tab !== \'semua\' ? ' . json_encode($tabLabels) . '[tab] : null'" />
                </div>
            @endif
        </div>
    </header>

    <div class="mx-auto max-w-xl space-y-3 px-3 pt-3 md:max-w-5xl md:px-4 lg:grid lg:grid-cols-2 lg:items-start lg:gap-3 lg:space-y-0 lg:pb-4 xl:max-w-7xl xl:grid-cols-3">
        {{-- Cari nota dengan nomor WhatsApp --}}
        <form wire:submit="searchOrders" novalidate class="rounded-2xl bg-base-100 p-4 lg:col-span-full">
            <label for="phone" class="shop-label">Cari pesanan dengan nomor WhatsApp</label>
            <div class="flex gap-2">
                <input id="phone" type="tel" inputmode="tel" autocomplete="tel" wire:model="phone" placeholder="081234567890" class="shop-input min-w-0 flex-1">
                <button type="submit" class="shop-btn shop-btn-primary" wire:loading.attr="disabled" wire:target="searchOrders">
                    <span wire:loading wire:target="searchOrders" class="loading loading-spinner loading-xs"></span>
                    Cari
                </button>
            </div>
        </form>

        @if ($needsVerification)
            <div class="rounded-2xl bg-warning/15 p-4 text-[13px] text-warning-content lg:col-span-full">
                <p class="font-extrabold">Verifikasi nomor untuk melihat semua pesanan</p>
                <p class="mt-1 leading-relaxed">Demi keamanan, pesanan dengan nomor ini hanya tampil penuh setelah nomor dibuktikan milik Anda.</p>
                @if ($waGatewayAvailable)
                    <button type="button" wire:click="startPhoneVerification" wire:loading.attr="disabled" wire:target="startPhoneVerification" class="shop-btn shop-btn-primary mt-3 w-full">
                        <span wire:loading wire:target="startPhoneVerification" class="loading loading-spinner loading-xs"></span>
                        <x-shop.icon name="chat" class="size-5" />
                        Verifikasi lewat WhatsApp
                    </button>
                @else
                    <p class="mt-2 font-semibold">Layanan verifikasi sedang tidak aktif. Buka pesanan lewat tautan nota Anda atau hubungi warung.</p>
                @endif
            </div>
        @endif

        @forelse ($orders as $order)
            @php
                $uniqueProductCount = $order->items->pluck('product_id')->filter()->unique()->count();
                $reviewedCount = (int) ($reviewedCountsByOrder[$order->id] ?? 0);
                $needsReview = $order->order_status === 'completed' && $uniqueProductCount > $reviewedCount;
                [$label, $tone, $group] = $statusMap[$order->order_status] ?? [$order->order_status, 'bg-base-200', 'aktif'];
                if ($order->order_status === 'pending' && $order->payment_status === 'waiting_verification') { [$label, $tone] = ['Menunggu konfirmasi', 'bg-info/12 text-info']; }
                $first = $order->items->first();
                $rest = $order->items->count() - 1;
            @endphp

            <a
                href="{{ route('orders.show', $order->order_code) }}"
                wire:navigate
                wire:key="hist-{{ $order->id }}"
                x-show="tab === 'semua' || tab === '{{ $group }}'"
                class="block rounded-2xl bg-base-100 p-4 transition active:scale-[0.99]"
            >
                <div class="flex items-center justify-between gap-2 text-xs">
                    <span class="text-base-content/55">{{ $order->created_at->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') }}</span>
                    <span class="rounded-full px-2.5 py-1 font-bold {{ $tone }}">{{ $label }}</span>
                </div>

                <p class="mt-2 truncate text-sm font-bold">{{ $first?->product_name_snapshot ?? $order->order_code }}</p>
                <p class="text-xs text-base-content/55">
                    {{ $first ? $first->qty . ' × ' . $first->unit_name_snapshot : '' }}@if ($rest > 0), +{{ $rest }} barang lain @endif
                </p>

                <div class="mt-3 flex items-end justify-between gap-3 border-t border-base-300 pt-3">
                    <div>
                        <p class="text-[11px] text-base-content/55">Total belanja</p>
                        <p class="text-[15px] font-extrabold leading-tight">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</p>
                    </div>
                    @if ($needsReview)
                        <span class="shop-btn shop-btn-outline shop-btn-sm">Beri ulasan</span>
                    @else
                        <span class="text-xs font-semibold text-base-content/55">{{ $order->order_code }}</span>
                    @endif
                </div>
            </a>
        @empty
            @unless ($needsVerification)
            <div class="rounded-2xl bg-base-100 px-6 py-12 text-center lg:col-span-full">
                <span class="mx-auto mb-3 grid size-16 place-items-center rounded-full bg-accent/10 text-primary">
                    <x-shop.icon name="receipt" class="size-8" />
                </span>
                <p class="font-extrabold">{{ $normalizedPhone !== '' ? 'Belum ada pesanan untuk nomor ini' : 'Lihat pesanan Anda' }}</p>
                <p class="mt-1 text-sm text-base-content/60">
                    {{ $normalizedPhone !== '' ? 'Periksa lagi nomornya, atau mulai belanja.' : 'Masukkan nomor WhatsApp yang dipakai saat memesan.' }}
                </p>
                <div class="mt-4 flex justify-center gap-2">
                    <a href="{{ route('home') }}" wire:navigate class="shop-btn shop-btn-primary shop-btn-sm">Mulai belanja</a>
                    @guest
                        <a href="{{ route('customer.login', ['redirect' => 'orders']) }}" wire:navigate class="shop-btn shop-btn-outline shop-btn-sm">Masuk akun</a>
                    @endguest
                </div>
            </div>
            @endunless
        @endforelse

        <x-shop.install-app class="lg:col-span-full" />
    </div>

    @if ($showVerificationModal)
        <x-shop.phone-verify-sheet :code="$verificationCode" :url="$verificationWaUrl" />
    @endif
</div>