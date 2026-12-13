<div class="space-y-4 pb-6">
    <div class="flex items-center justify-between gap-2">
        <div>
            <h1 class="font-bold text-lg">Riwayat Pesanan</h1>
            <p class="text-xs text-base-content/60">Pantau status pesanan & nota belanja Anda</p>
        </div>

        @auth
            <a href="{{ route('customer.account') }}" wire:navigate class="btn btn-xs bg-base-100 border-base-300 rounded-xl font-semibold">
                👤 {{ auth()->user()->name }}
            </a>
        @else
            <a href="{{ route('customer.login', ['redirect' => 'orders']) }}" wire:navigate class="btn btn-xs btn-outline btn-primary rounded-xl font-bold">
                Masuk Akun
            </a>
        @endauth
    </div>

    <form wire:submit="searchOrders" class="bg-base-100 p-3.5 rounded-2xl shadow-xs border border-base-200 flex gap-2">
        <input
            type="tel"
            wire:model="phone"
            placeholder="Masukkan nomor WhatsApp (0812...)"
            class="input input-bordered input-sm flex-1 rounded-xl"
        />
        <button type="submit" class="btn btn-primary btn-sm rounded-xl font-bold">
            Cari Nota
        </button>
    </form>

    <div class="space-y-2.5">
        @forelse ($orders as $order)
            @php
                $uniqueProductCount = $order->items->pluck('product_id')->filter()->unique()->count();
                $reviewedCount = (int) ($reviewedCountsByOrder[$order->id] ?? 0);
                $needsReview = $order->order_status === 'completed' && $uniqueProductCount > $reviewedCount;
            @endphp

            <a
                href="{{ route('orders.show', $order->order_code) }}"
                wire:navigate
                wire:key="hist-{{ $order->id }}"
                class="block bg-base-100 p-4 rounded-2xl shadow-xs border {{ $needsReview ? 'border-warning/60' : 'border-base-200' }} hover:border-primary/40 transition space-y-2"
            >
                <div class="flex items-center justify-between gap-2">
                    <span class="font-extrabold text-sm text-primary">{{ $order->order_code }}</span>
                    <span class="badge badge-xs badge-outline uppercase font-semibold">
                        {{ str_replace('_', ' ', $order->order_status) }}
                    </span>
                </div>

                <p class="text-xs text-base-content/70">
                    {{ $order->items->count() }} jenis barang · Ambil: <strong>{{ $order->pickup_time_slot }}</strong>
                </p>

                @if ($needsReview)
                    <div class="inline-flex items-center gap-1 text-[11px] font-bold text-warning-content bg-warning/20 px-2.5 py-1 rounded-lg">
                        ⭐ Beri ulasan bintang 5 untuk barang ini →
                    </div>
                @endif

                <div class="pt-1.5 border-t border-base-200 flex items-center justify-between text-xs">
                    <span class="text-base-content/50">{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</span>
                    <span class="font-extrabold text-sm">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
                </div>
            </a>
        @empty
            <div class="bg-base-100 rounded-2xl p-8 text-center shadow-xs space-y-2">
                <p class="text-3xl">🧾</p>
                <p class="font-semibold text-sm">
                    {{ $normalizedPhone !== '' ? 'Belum ada pesanan untuk nomor ini' : 'Masukkan nomor WhatsApp untuk melihat nota' }}
                </p>
                @guest
                    <p class="text-xs text-base-content/60">
                        Atau <a href="{{ route('customer.login', ['redirect' => 'orders']) }}" wire:navigate class="text-primary font-bold underline">masuk ke akun</a> agar nota tersimpan otomatis.
                    </p>
                @endguest
            </div>
        @endforelse
    </div>
</div>