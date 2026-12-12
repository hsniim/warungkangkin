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

    <form wire:submit="placeOrder" class="space-y-4">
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
                <label class="label py-1 text-xs font-semibold">Nomor WhatsApp *</label>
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

        {{-- 2. Metode Pembayaran --}}
        <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-2.5">
            <h2 class="font-bold text-sm text-base-content/80">2. Pilih Metode Pembayaran</h2>

            <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition {{ $payment_method === 'cod' ? 'border-primary bg-primary/5' : 'border-base-300' }}">
                <input type="radio" wire:model.live="payment_method" value="cod" class="radio radio-primary radio-sm" />
                <div class="flex-1">
                    <p class="font-semibold text-sm">💵 Bayar di Tempat (COD Warung)</p>
                    <p class="text-xs text-base-content/60">Bayar tunai saat mengambil belanjaan di warung</p>
                </div>
            </label>

            <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition {{ $payment_method === 'qris' ? 'border-primary bg-primary/5' : 'border-base-300' }}">
                <input type="radio" wire:model.live="payment_method" value="qris" class="radio radio-primary radio-sm" />
                <div class="flex-1">
                    <p class="font-semibold text-sm">📱 QRIS {{ $storeSetting->store_name }}</p>
                    <p class="text-xs text-base-content/60">Scan QRIS (GoPay, OVO, DANA, ShopeePay, Mobile Banking)</p>
                </div>
            </label>

            <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition {{ $payment_method === 'transfer' ? 'border-primary bg-primary/5' : 'border-base-300' }}">
                <input type="radio" wire:model.live="payment_method" value="transfer" class="radio radio-primary radio-sm" />
                <div class="flex-1">
                    <p class="font-semibold text-sm">🏦 Transfer Bank</p>
                    <p class="text-xs text-base-content/60">Transfer ke rekening {{ $storeSetting->store_name }}</p>
                </div>
            </label>
        </div>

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
            class="btn btn-primary w-full rounded-xl font-bold text-base shadow-sm"
        >
            <span wire:loading.remove>Buat Pesanan Sekarang</span>
            <span wire:loading>Memproses Pesanan...</span>
        </button>
    </form>
</div>