<div class="space-y-4 pb-6">
    @php
        $statusLabels = [
            'pending' => ['text' => 'Menunggu Pembayaran', 'badge' => 'badge-warning'],
            'confirmed' => ['text' => 'Pesanan Diterima', 'badge' => 'badge-info'],
            'packing' => ['text' => 'Sedang Dikemas', 'badge' => 'badge-info'],
            'ready_for_pickup' => ['text' => 'Siap Diambil di Warung', 'badge' => 'badge-success'],
            'completed' => ['text' => 'Selesai Diambil', 'badge' => 'badge-neutral'],
            'cancelled' => ['text' => 'Dibatalkan', 'badge' => 'badge-error'],
        ];

        $currentStatus = $statusLabels[$order->order_status] ?? ['text' => $order->order_status, 'badge' => 'badge-ghost'];

        $waAdmin = preg_replace('/^0/', '62', $storeSetting->whatsapp_number);
        $waText = urlencode("Halo {$storeSetting->store_name}, saya ingin konfirmasi pesanan *{$order->order_code}* atas nama *{$order->customer_name}* (Total: Rp " . number_format($order->total_amount, 0, ',', '.') . ").");
    @endphp

    {{-- Header Status Nota --}}
    <div class="bg-base-100 p-5 rounded-2xl shadow-xs border border-base-200 text-center space-y-2">
        <span class="badge {{ $currentStatus['badge'] }} font-semibold py-3 px-3">
            {{ $currentStatus['text'] }}
        </span>
        <h1 class="font-extrabold text-xl tracking-wide">{{ $order->order_code }}</h1>
        <p class="text-xs text-base-content/60">
            Jadwal Ambil: <span class="font-semibold text-base-content">{{ $order->pickup_time_slot }}</span>
        </p>

        @if ($order->order_status === 'pending' && $order->expires_at)
            <p class="text-[11px] text-warning font-medium">
                Selesaikan pembayaran sebelum pukul {{ $order->expires_at->timezone('Asia/Jakarta')->format('H:i') }} WIB
            </p>
        @endif
    </div>

    {{-- Lokasi Warung & Google Maps --}}
    <div class="bg-base-100 p-3.5 rounded-2xl shadow-xs border border-base-200 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <p class="text-xs font-bold">📍 Alamat Pengambilan</p>
            <p class="text-xs text-base-content/70 line-clamp-2 mt-0.5">{{ $storeSetting->address }}</p>
        </div>
        @if ($storeSetting->maps_url)
            <a href="{{ $storeSetting->maps_url }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline btn-primary shrink-0 rounded-xl">
                Buka Maps
            </a>
        @endif
    </div>

    {{-- Instruksi Pembayaran Non-Tunai (Transfer / QRIS) --}}
    @if (in_array($order->payment_method, ['transfer', 'qris']) && $order->order_status !== 'cancelled')
        <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-sm">
                    {{ $order->payment_method === 'qris' ? 'Pembayaran via QRIS' : 'Pembayaran via Transfer Bank' }}
                </h2>
                @if ($order->payment_status === 'paid')
                    <span class="badge badge-success badge-sm font-semibold">Lunas</span>
                @elseif ($order->payment_status === 'waiting_verification')
                    <span class="badge badge-warning badge-sm font-semibold">Menunggu Dicek</span>
                @else
                    <span class="badge badge-error badge-sm font-semibold">Belum Dibayar</span>
                @endif
            </div>

            @if ($order->payment_status === 'unpaid')
                @foreach ($paymentAccounts as $account)
                    <div class="p-3 rounded-xl bg-base-200/70 space-y-2">
                        <p class="text-xs text-base-content/70 font-medium">{{ $account->provider_name }} · a.n. {{ $account->account_holder }}</p>

                        @if ($account->type === 'transfer' && $account->account_number)
                            <div
                                x-data="{ copied: false }"
                                class="flex items-center justify-between bg-base-100 px-3 py-2 rounded-lg border border-base-300"
                            >
                                <span class="font-mono font-bold text-base">{{ $account->account_number }}</span>
                                <button
                                    type="button"
                                    x-on:click="navigator.clipboard.writeText('{{ $account->account_number }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="btn btn-xs btn-primary"
                                >
                                    <span x-show="!copied">Salin</span>
                                    <span x-show="copied">Tersalin!</span>
                                </button>
                            </div>
                        @endif

                        @if ($account->type === 'qris')
                            @if ($account->qr_image_path)
                                <img src="{{ asset('storage/' . $account->qr_image_path) }}" alt="QRIS Warung Kangkin" class="w-56 mx-auto rounded-xl border border-base-300 bg-white">
                            @else
                                <div class="p-4 text-center bg-base-100 rounded-xl border border-dashed border-base-300 text-xs text-base-content/70">
                                    Gambar QRIS belum diunggah admin. Silakan scan QRIS di meja warung atau hubungi WhatsApp warung.
                                </div>
                            @endif
                        @endif
                    </div>
                @endforeach

                <form
                    wire:submit="uploadProof"
                    x-data="{
                        compressing: false,
                        async handleFile(event) {
                            const rawFile = event.target.files[0];
                            if (!rawFile) return;
                            this.compressing = true;
                            const compressed = await window.warungCompressImage(rawFile, 1280, 0.78);
                            $wire.upload('paymentProof', compressed, () => {
                                this.compressing = false;
                            }, () => {
                                this.compressing = false;
                            });
                        }
                    }"
                    class="space-y-2 pt-1"
                >
                    <label class="block text-xs font-semibold">Unggah Bukti Pembayaran</label>
                    <input
                        type="file"
                        x-on:change="handleFile($event)"
                        accept="image/*"
                        class="file-input file-input-bordered file-input-sm w-full rounded-xl"
                    />
                    @error('paymentProof') <p class="text-error text-xs">{{ $message }}</p> @enderror

                    <div x-show="compressing" style="display: none;" class="text-xs text-info font-medium">
                        Mengecilkan ukuran foto otomatis agar cepat terunggah...
                    </div>

                    <div wire:loading wire:target="paymentProof" class="text-xs text-primary font-medium">
                        Mengunggah pratinjau gambar...
                    </div>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:offline.attr="disabled"
                        x-bind:disabled="compressing"
                        class="btn btn-primary btn-sm w-full rounded-xl font-bold"
                    >
                        Kirim Bukti Pembayaran
                    </button>
                </form>

            @elseif ($order->payment_proof_path)
                <div class="space-y-2">
                    <p class="text-xs text-base-content/60">Bukti pembayaran yang diunggah:</p>
                    <img src="{{ asset('storage/' . $order->payment_proof_path) }}" alt="Bukti Bayar" class="max-h-56 rounded-xl border border-base-300 object-contain">
                </div>
            @endif
        </div>
    @endif

    {{-- Form Rating & Ulasan (Hanya Muncul Jika Pesanan Sudah Selesai Diambil) --}}
    @if ($order->order_status === 'completed')
        <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
            <div>
                <h2 class="font-bold text-sm">⭐ Nilai Produk Belanjaan Anda</h2>
                <p class="text-xs text-base-content/60">Ulasan Anda membantu pembeli lain di Warung Kangkin</p>
            </div>

            @foreach ($order->items->unique('product_id') as $item)
                @if ($item->product_id)
                    @php
                        $existingReview = $order->reviews->firstWhere('product_id', $item->product_id);
                    @endphp

                    <div wire:key="rev-box-{{ $item->product_id }}" class="p-3 rounded-xl bg-base-200/60 space-y-2">
                        <p class="font-semibold text-xs">{{ $item->product_name_snapshot }}</p>

                        @if ($existingReview)
                            <div class="text-xs space-y-1">
                                <p class="text-warning font-bold">
                                    {{ str_repeat('★', $existingReview->rating) }}{{ str_repeat('☆', 5 - $existingReview->rating) }}
                                    <span class="text-success font-medium ml-1">Terkirim</span>
                                </p>
                                @if ($existingReview->comment)
                                    <p class="text-base-content/70">"{{ $existingReview->comment }}"</p>
                                @endif
                            </div>
                        @elseif (isset($reviewInputs[$item->product_id]))
                            <form wire:submit="submitReview({{ $item->product_id }})" class="space-y-2">
                                <div class="flex items-center gap-1">
                                    @for ($star = 1; $star <= 5; $star++)
                                        <button
                                            type="button"
                                            wire:click="$set('reviewInputs.{{ $item->product_id }}.rating', {{ $star }})"
                                            class="text-xl cursor-pointer {{ ($reviewInputs[$item->product_id]['rating'] ?? 5) >= $star ? 'text-warning' : 'text-base-300' }}"
                                        >★</button>
                                    @endfor
                                </div>

                                <input
                                    type="text"
                                    wire:model="reviewInputs.{{ $item->product_id }}.comment"
                                    placeholder="Tulis pengalaman belanja Anda (opsional)..."
                                    class="input input-bordered input-xs w-full bg-base-100 rounded-lg"
                                />

                                <button type="submit" class="btn btn-primary btn-xs rounded-lg font-bold">
                                    Kirim Ulasan
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    {{-- Rincian Barang --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
        <div class="flex justify-between text-xs text-base-content/70">
            <span>Pemesan: <strong class="text-base-content">{{ $order->customer_name }}</strong></span>
            <span>Metode: <strong class="uppercase text-base-content">{{ $order->payment_method }}</strong></span>
        </div>

        <div class="divide-y divide-base-200 border-t border-base-200">
            @foreach ($order->items as $item)
                <div class="py-2.5 flex justify-between items-start text-sm gap-2">
                    <div>
                        <p class="font-medium">{{ $item->product_name_snapshot }}</p>
                        <p class="text-xs text-base-content/60">
                            {{ $item->qty }}x {{ $item->unit_name_snapshot }} (@ Rp {{ number_format($item->unit_price, 0, ',', '.') }})
                        </p>
                    </div>
                    <span class="font-semibold shrink-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>

        @if ($order->notes)
            <div class="p-2.5 rounded-xl bg-base-200/70 text-xs">
                <span class="font-semibold">Catatan:</span> {{ $order->notes }}
            </div>
        @endif

        <div class="pt-2 border-t border-base-200 flex justify-between items-center">
            <span class="font-bold text-sm">Total Bayar</span>
            <span class="font-extrabold text-lg text-primary">
                Rp {{ number_format($order->total_amount, 0, ',', '.') }}
            </span>
        </div>
    </div>

    {{-- Tombol Aksi --}}
    <div class="space-y-2">
        @if (in_array($order->order_status, ['completed', 'cancelled'], true))
            <button
                type="button"
                wire:click="reorder"
                class="btn btn-primary w-full rounded-xl font-bold"
            >
                🔄 Pesan Lagi Barang Ini
            </button>
        @endif

        <a
            href="https://wa.me/{{ $waAdmin }}?text={{ $waText }}"
            target="_blank"
            rel="noopener"
            class="btn btn-outline btn-success w-full rounded-xl font-bold"
        >
            Konfirmasi ke WhatsApp Warung
        </a>

        <a href="{{ route('home') }}" wire:navigate class="btn btn-ghost w-full rounded-xl text-sm">
            ← Kembali Belanja
        </a>
    </div>
</div>