<div class="space-y-4 pb-6">
    {{-- Header Kembali --}}
    <div class="flex items-center gap-2">
        <a href="{{ route('home') }}" wire:navigate class="btn btn-sm btn-circle bg-base-100 border-base-300">
            ←
        </a>
        <div>
            <h1 class="font-bold text-lg leading-tight">Konfirmasi Pesanan</h1>
            <p class="text-xs text-base-content/60">Pesanan disiapkan untuk diambil di Warung Kangkin</p>
        </div>
    </div>

    <form wire:submit="placeOrder" class="space-y-4">
        {{-- 1. Data Pemesan & Waktu Ambil --}}
        <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
            <h2 class="font-bold text-sm text-base-content/80">1. Data Pengambilan</h2>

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
                <label class="label py-1 text-xs font-semibold">Perkiraan Jam Ambil di Warung</label>
                <select wire:model="pickup_time_slot" class="select select-bordered w-full rounded-xl bg-base-100">
                    @foreach ($pickupSlots as $slot)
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
                    <p class="font-semibold text-sm">📱 QRIS Warung Kangkin</p>
                    <p class="text-xs text-base-content/60">Scan QRIS (GoPay, OVO, DANA, ShopeePay, Mobile Banking)</p>
                </div>
            </label>

            <label class="flex items-center gap-3 p-3 rounded-xl border cursor-pointer transition {{ $payment_method === 'transfer' ? 'border-primary bg-primary/5' : 'border-base-300' }}">
                <input type="radio" wire:model.live="payment_method" value="transfer" class="radio radio-primary radio-sm" />
                <div class="flex-1">
                    <p class="font-semibold text-sm">🏦 Transfer Bank</p>
                    <p class="text-xs text-base-content/60">Transfer ke rekening BCA Warung Kangkin</p>
                </div>
            </label>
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
            class="btn btn-primary w-full rounded-xl font-bold text-base shadow-sm"
        >
            <span wire:loading.remove>Buat Pesanan Sekarang</span>
            <span wire:loading>Memproses Pesanan...</span>
        </button>
    </form>
</div>