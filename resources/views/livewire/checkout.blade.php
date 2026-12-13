<div class="space-y-4 pb-6">
    {{-- Header Kembali --}}
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <a href="{{ route('home') }}" wire:navigate class="btn btn-sm btn-circle bg-base-100 border-base-300">
                ←
            </a>
            <div>
                <h1 class="font-bold text-lg leading-tight">
                    {{ $mode === 'express' ? 'Beli Langsung' : 'Konfirmasi Pesanan' }}
                </h1>
                <p class="text-xs text-base-content/60">Ambil langsung di {{ $storeSetting->store_name }}</p>
            </div>
        </div>

        @if ($mode === 'express')
            <span class="badge badge-primary badge-sm font-semibold">Express</span>
        @endif
    </div>

    {{-- Peringatan Perubahan Harga / Stok di Keranjang --}}
    @if (! empty($cartWarnings))
        <div class="bg-warning/15 border border-warning/50 p-3.5 rounded-2xl space-y-1 text-xs">
            <p class="font-bold text-warning-content">⚠️ Penyesuaian Daftar Belanja:</p>
            <ul class="list-disc list-inside space-y-0.5 text-base-content/80">
                @foreach ($cartWarnings as $warn)
                    <li>{{ $warn }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Info Lokasi Warung & Google Maps --}}
    <div class="bg-base-100 p-3.5 rounded-2xl shadow-xs border border-base-200 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-bold text-base-content">📍 Lokasi Pengambilan</p>
            <p class="text-xs text-base-content/70 line-clamp-2 mt-0.5">{{ $storeSetting->address }}</p>
        </div>
        @if ($storeSetting->maps_url)
            <a href="{{ $storeSetting->maps_url }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline btn-primary shrink-0 rounded-xl">
                Google Maps
            </a>
        @endif
    </div>

    <form wire:submit="reviewBeforeOrder" class="space-y-4">
        {{-- Info Akun Pembeli (Opsional) --}}
        @auth
            <div class="bg-primary/10 border border-primary/25 px-3.5 py-2.5 rounded-2xl flex items-center justify-between gap-2 text-xs">
                <span>👤 Masuk sebagai <strong>{{ auth()->user()->name }}</strong> (Data terisi otomatis)</span>
                <a href="{{ route('customer.account') }}" wire:navigate class="link link-primary font-semibold shrink-0">Akun</a>
            </div>
        @else
            <div class="bg-base-100 border border-base-200 px-3.5 py-2.5 rounded-2xl flex items-center justify-between gap-2 text-xs">
                <span class="text-base-content/75">Pelanggan tetap? Masuk agar nama & WA terisi otomatis.</span>
                <a
                    href="{{ route('customer.login', ['redirect' => 'checkout']) }}"
                    wire:navigate
                    class="btn btn-xs btn-outline btn-primary rounded-lg shrink-0 font-bold"
                >
                    Masuk / Daftar
                </a>
            </div>
        @endauth

        {{-- 1. Data Pemesan & Waktu Ambil Real-Time --}}
        <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
            <h2 class="font-bold text-sm text-base-content/80">1. Data Pengambilan</h2>

            @if (! empty($slotInfo['status_banner']))
                <div class="p-2.5 rounded-xl bg-warning/15 border border-warning/40 text-xs text-base-content">
                    🕒 {{ $slotInfo['status_banner'] }}
                </div>
            @endif

            <div>
                <label class="label py-1 text-xs font-semibold">Nama Pemesan *</label>
                <input
                    type="text"
                    wire:model="customer_name"
                    placeholder="Contoh: Ibu Siti / Pak Budi"
                    class="input input-bordered w-full rounded-xl bg-base-100"
                />
                @error('customer_name') <p class="text-error text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label py-1 text-xs font-semibold">Nomor WhatsApp Aktif *</label>
                <input
                    type="tel"
                    wire:model="customer_phone"
                    placeholder="Contoh: 081234567890"
                    class="input input-bordered w-full rounded-xl bg-base-100"
                />
                @error('customer_phone') <p class="text-error text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="label py-1 text-xs font-semibold">Perkiraan Jam Ambil (Otomatis Sesuai Jam Sekarang)</label>
                <select wire:model="pickup_time_slot" class="select select-bordered w-full rounded-xl bg-base-100">
                    @foreach ($slotInfo['slots'] as $slot)
                        <option value="{{ $slot }}">{{ $slot }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label py-1 text-xs font-semibold">Catatan Tambahan (Opsional)</label>
                <input
                    type="text"
                    wire:model="notes"
                    placeholder="Misal: Telur dipisah kantongnya"
                    class="input input-bordered w-full rounded-xl bg-base-100"
                />
            </div>
        </div>

        {{-- 2. Metode Pembayaran Dinamis --}}
        <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-2.5">
            <h2 class="font-bold text-sm text-base-content/80">2. Pilih Metode Pembayaran</h2>

            <label class="flex items-center gap-3 p-3 rounded-xl border transition {{ ! $availability['can_cod'] ? 'opacity-50 cursor-not-allowed bg-base-200/50 border-base-200' : ($payment_method === 'cod' ? 'border-primary bg-primary/5 cursor-pointer' : 'border-base-300 cursor-pointer') }}">
                <input
                    type="radio"
                    wire:model.live="payment_method"
                    value="cod"
                    @disabled(! $availability['can_cod'])
                    class="radio radio-primary radio-sm"
                />
                <div class="flex-1">
                    <p class="font-semibold text-sm">💵 Bayar di Tempat (COD Warung)</p>
                    @if ($availability['can_cod'])
                        <p class="text-xs text-base-content/60">Bayar tunai saat mengambil belanjaan di warung</p>
                    @else
                        <p class="text-xs text-error font-medium">
                            Tidak tersedia untuk belanja di atas Rp {{ number_format($availability['max_cod'], 0, ',', '.') }}. Silakan bayar via QRIS atau Transfer.
                        </p>
                    @endif
                </div>
            </label>

            @if ($availability['has_qris'])
                <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition {{ $payment_method === 'qris' ? 'border-primary bg-primary/5' : 'border-base-300' }}">
                    <input type="radio" wire:model.live="payment_method" value="qris" class="radio radio-primary radio-sm" />
                    <div class="flex-1">
                        <p class="font-semibold text-sm">📱 QRIS {{ $storeSetting->store_name }}</p>
                        <p class="text-xs text-base-content/60">Scan QRIS (GoPay, OVO, DANA, ShopeePay, Mobile Banking)</p>
                    </div>
                </label>
            @endif

            @if ($availability['has_transfer'])
                <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition {{ $payment_method === 'transfer' ? 'border-primary bg-primary/5' : 'border-base-300' }}">
                    <input type="radio" wire:model.live="payment_method" value="transfer" class="radio radio-primary radio-sm" />
                    <div class="flex-1">
                        <p class="font-semibold text-sm">🏦 Transfer Bank</p>
                        <p class="text-xs text-base-content/60">Transfer ke rekening {{ $storeSetting->store_name }}</p>
                    </div>
                </label>
            @endif
        </div>

        {{-- 3. Ringkasan Belanja --}}
        <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-2.5">
            <h2 class="font-bold text-sm text-base-content/80">3. Ringkasan Belanja ({{ $cart['total_items'] }} item)</h2>

            <div class="divide-y divide-base-200">
                @foreach ($cart['items'] as $item)
                    <div class="py-2 flex justify-between items-start text-sm gap-2">
                        <div>
                            <p class="font-medium">{{ $item['product_name'] }}</p>
                            <p class="text-xs text-base-content/60">{{ $item['qty'] }}x {{ $item['unit_name'] }}</p>
                        </div>
                        <span class="font-semibold shrink-0">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>

            <div class="pt-2 border-t border-base-200 flex justify-between items-center">
                <span class="font-bold text-sm">Total Pembayaran</span>
                <span class="font-extrabold text-lg text-primary">
                    Rp {{ number_format($cart['total_amount'], 0, ',', '.') }}
                </span>
            </div>
        </div>

        <button
            type="submit"
            wire:loading.attr="disabled"
            wire:offline.attr="disabled"
            class="btn btn-primary w-full rounded-xl font-bold text-base shadow-sm"
        >
            Buat Pesanan Sekarang
        </button>
    </form>

    {{-- Modal Konfirmasi Tengah Layar Sebelum Membuat Pesanan --}}
    @if ($showConfirmModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/65 p-4">
            <div class="bg-base-100 w-full max-w-sm rounded-2xl shadow-2xl p-5 space-y-3.5">
                <div class="text-center space-y-1">
                    <p class="text-3xl">🛒</p>
                    <h3 class="font-extrabold text-base">Pastikan Pesanan Sudah Benar</h3>
                    <p class="text-xs text-base-content/70">
                        Periksa kembali data pengambilan dan total belanja Anda sebelum pesanan diteruskan ke warung.
                    </p>
                </div>

                <div class="p-3 rounded-xl bg-base-200/75 space-y-1.5 text-xs">
                    <div class="flex justify-between gap-2">
                        <span class="text-base-content/60">Pemesan:</span>
                        <strong class="text-right">{{ $customer_name }} ({{ $customer_phone }})</strong>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-base-content/60">Jam Ambil:</span>
                        <strong class="text-right">{{ $pickup_time_slot }}</strong>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-base-content/60">Metode Bayar:</span>
                        <strong class="uppercase text-right">{{ $payment_method }}</strong>
                    </div>
                    <div class="flex justify-between gap-2">
                        <span class="text-base-content/60">Jumlah Barang:</span>
                        <strong>{{ $cart['total_items'] }} item</strong>
                    </div>
                    <div class="pt-1.5 border-t border-base-300 flex justify-between items-center text-sm">
                        <span class="font-bold">Total Tagihan:</span>
                        <span class="font-extrabold text-primary">Rp {{ number_format($cart['total_amount'], 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button
                        type="button"
                        wire:click="$set('showConfirmModal', false)"
                        class="btn btn-ghost btn-sm rounded-xl"
                    >
                        Periksa Lagi
                    </button>
                    <button
                        type="button"
                        wire:click="placeOrder"
                        wire:loading.attr="disabled"
                        class="btn btn-primary btn-sm rounded-xl font-bold"
                    >
                        <span wire:loading.remove wire:target="placeOrder">Ya, Buat Pesanan</span>
                        <span wire:loading wire:target="placeOrder">Memproses...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>