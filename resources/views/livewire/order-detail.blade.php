<div @if (! in_array($order->order_status, ['completed', 'cancelled'], true)) wire:poll.15s @endif class="space-y-4 pb-8">
    {{-- Header Nota --}}
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <a href="{{ route('orders.index') }}" wire:navigate class="btn btn-sm btn-circle bg-base-100 border-base-300">
                ←
            </a>
            <div>
                <p class="text-[11px] text-base-content/60">Kode Nota Pesanan</p>
                <h1 class="font-extrabold text-base text-primary">{{ $order->order_code }}</h1>
            </div>
        </div>

        <span class="badge {{ $statusDisplay['badge'] }} badge-sm font-bold py-3 px-3">
            {{ $statusDisplay['label'] }}
        </span>
    </div>

    {{-- Ajakan Halus Mengisi Ulasan Bintang 5 Setelah Barang Diambil --}}
    @if ($order->order_status === 'completed')
        <div class="bg-warning/10 border border-warning/40 p-4 rounded-2xl space-y-2.5">
            <div class="flex items-start gap-2.5">
                <span class="text-2xl leading-none">⭐</span>
                <div>
                    <p class="font-bold text-sm text-base-content">Puas dengan belanjaan Anda?</p>
                    <p class="text-xs text-base-content/75 mt-0.5">
                        Yuk bantu warga sekitar dengan memberikan ulasan bintang 5 dan foto barang yang baru diambil!
                    </p>
                </div>
            </div>

            <div class="space-y-1.5 pt-1">
                @foreach ($order->items->unique('product_id') as $revItem)
                    @if ($revItem->product && $revItem->product->is_active)
                        @php $existingRev = $reviewedByProduct->get($revItem->product_id); @endphp
                        <div class="bg-base-100 px-3 py-2 rounded-xl flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold truncate">{{ $revItem->product_name_snapshot }}</span>
                            @if ($existingRev)
                                <a
                                    href="{{ route('products.show', ['product' => $revItem->product->slug, 'review_order' => $order->order_code]) }}#ulasan"
                                    wire:navigate
                                    class="badge badge-xs badge-success font-semibold shrink-0 py-2.5 px-2.5"
                                >
                                    ✓ Diulas ({{ $existingRev->rating }}★)
                                </a>
                            @else
                                <a
                                    href="{{ route('products.show', ['product' => $revItem->product->slug, 'review_order' => $order->order_code]) }}#ulasan"
                                    wire:navigate
                                    class="btn btn-xs btn-warning font-bold rounded-lg shrink-0"
                                >
                                    ⭐ Beri Ulasan
                                </a>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    {{-- Banner Status Utama --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-2">
        <p class="text-xs font-semibold text-base-content">{{ $statusDisplay['desc'] }}</p>

        <div class="text-xs text-base-content/70 flex flex-wrap gap-x-4 gap-y-1 pt-1 border-t border-base-200">
            <span>Pemesan: <strong>{{ $order->customer_name }}</strong></span>
            <span>Ambil: <strong>{{ $order->pickup_time_slot }}</strong></span>
            <span>Metode: <strong class="uppercase">{{ $order->payment_method }}</strong></span>
        </div>

        @if ($order->order_status === 'pending' && $order->payment_status === 'unpaid' && $order->expires_at)
            <p class="text-[11px] text-warning font-semibold">
                ⏳ Batas waktu pembayaran hingga {{ $order->expires_at->timezone('Asia/Jakarta')->format('H:i') }} WIB.
            </p>
        @endif
    </div>

    {{-- Instruksi & Upload Bukti Pembayaran (QRIS / Transfer) --}}
    @if (in_array($order->payment_method, ['qris', 'transfer'], true) && $order->order_status !== 'cancelled')
        <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-sm">Pembayaran {{ strtoupper($order->payment_method) }}</h2>
                <span class="font-extrabold text-base text-primary">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
            </div>

            @if ($order->payment_method === 'qris' && $qrisAccount && $qrisAccount->qr_image_path)
                <div class="p-3 bg-base-200/70 rounded-xl text-center space-y-1.5">
                    <img
                        src="/storage/{{ ltrim($qrisAccount->qr_image_path, '/') }}"
                        alt="QRIS {{ $storeSetting->store_name }}"
                        class="w-52 mx-auto rounded-xl border border-base-300 bg-white"
                    >
                    <p class="text-xs text-base-content/70">a.n. <strong>{{ $qrisAccount->account_holder }}</strong></p>
                </div>
            @elseif ($order->payment_method === 'transfer')
                <div class="space-y-2">
                    @foreach ($bankAccounts as $bank)
                        <div class="p-3 rounded-xl bg-base-200/70 border border-base-300 flex items-center justify-between gap-2 text-xs">
                            <div>
                                <p class="font-bold">{{ $bank->provider_name }}</p>
                                <p class="font-mono text-sm font-extrabold mt-0.5">{{ $bank->account_number }}</p>
                                <p class="text-base-content/60">a.n. {{ $bank->account_holder }}</p>
                            </div>
                            <button
                                type="button"
                                onclick="navigator.clipboard.writeText('{{ $bank->account_number }}')"
                                class="btn btn-xs btn-outline rounded-lg"
                            >
                                Salin
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($order->payment_proof_path)
                <div class="p-3 rounded-xl bg-info/10 border border-info/30 space-y-2">
                    <p class="text-xs font-bold text-info">
                        {{ $order->payment_status === 'paid' ? '✓ Pembayaran Telah Dikonfirmasi Lunas' : '⏳ Bukti Pembayaran Terkirim (Menunggu Konfirmasi)' }}
                    </p>
                    <img
                        src="/storage/{{ ltrim($order->payment_proof_path, '/') }}"
                        alt="Bukti Pembayaran"
                        class="w-full max-h-56 object-contain rounded-xl border border-base-300 bg-base-200"
                    >
                </div>
            @endif

            @if ($order->payment_status !== 'paid')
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
                    <label class="block text-xs font-semibold">
                        {{ $order->payment_proof_path ? 'Ganti Foto Bukti Pembayaran' : 'Unggah Bukti Pembayaran' }}
                    </label>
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
                        {{ $order->payment_proof_path ? 'Kirim Ulang Bukti Pembayaran' : 'Kirim Bukti Pembayaran' }}
                    </button>
                </form>
            @endif
        </div>
    @endif

    {{-- Rincian Barang --}}
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200 space-y-2.5">
        <h2 class="font-bold text-sm">Rincian Belanja</h2>

        <div class="divide-y divide-base-200 text-xs">
            @foreach ($order->items as $item)
                <div class="py-2 flex justify-between gap-2">
                    <div>
                        <p class="font-semibold text-sm">{{ $item->product_name_snapshot }}</p>
                        <p class="text-base-content/60">{{ $item->qty }}x {{ $item->unit_name_snapshot }} @ Rp {{ number_format($item->unit_price, 0, ',', '.') }}</p>
                    </div>
                    <span class="font-bold text-sm shrink-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                </div>
            @endforeach
        </div>

        @if ($order->notes)
            <p class="text-xs bg-base-200/70 p-2.5 rounded-xl text-base-content/80">
                Catatan: <strong>{{ $order->notes }}</strong>
            </p>
        @endif

        <div class="pt-2 border-t border-base-200 flex justify-between items-center">
            <span class="font-bold text-sm">Total Tagihan</span>
            <span class="font-extrabold text-lg text-primary">Rp {{ number_format($order->total_amount, 0, ',', '.') }}</span>
        </div>
    </div>

    {{-- Aksi Pembeli --}}
    @php
        $waAdmin = preg_replace('/^0/', '62', preg_replace('/\D+/', '', $storeSetting->whatsapp_number));
        $waAskMsg = urlencode("Halo Admin {$storeSetting->store_name}, saya ingin menanyakan pesanan dengan kode *{$order->order_code}* atas nama *{$order->customer_name}*.");
    @endphp

    <div class="space-y-2">
        @if ($canSelfCancel)
            <button
                type="button"
                wire:click="$set('showCancelConfirmModal', true)"
                class="btn btn-outline btn-error btn-sm w-full rounded-xl font-bold"
            >
                ✕ Batalkan Pesanan Ini
            </button>
        @endif

        @if (! in_array($order->order_status, ['completed', 'cancelled'], true))
            <a
                href="https://wa.me/{{ $waAdmin }}?text={{ $waAskMsg }}"
                target="_blank"
                rel="noopener"
                class="btn btn-outline btn-success btn-sm w-full rounded-xl font-semibold"
            >
                💬 Hubungi WhatsApp Warung
            </a>
        @else
            <button
                type="button"
                wire:click="reorder"
                class="btn btn-primary btn-sm w-full rounded-xl font-bold"
            >
                🔄 Pesan Lagi Barang Ini
            </button>
        @endif
    </div>

    {{-- Modal Konfirmasi Tengah Layar Pembatalan Pesanan --}}
    @if ($showCancelConfirmModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div class="bg-base-100 w-full max-w-sm rounded-2xl shadow-2xl p-5 space-y-3.5 text-center">
                <p class="text-3xl">⚠️</p>
                <h3 class="font-extrabold text-base">Batalkan Pesanan {{ $order->order_code }}?</h3>
                <p class="text-xs text-base-content/70">
                    Pesanan akan dibatalkan dan barang yang Anda pesan akan dikembalikan ke rak katalog warung.
                </p>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button
                        type="button"
                        wire:click="$set('showCancelConfirmModal', false)"
                        class="btn btn-ghost btn-sm rounded-xl"
                    >
                        Tidak, Kembali
                    </button>
                    <button
                        type="button"
                        wire:click="cancelByCustomer"
                        class="btn btn-error btn-sm text-error-content rounded-xl font-bold"
                    >
                        Ya, Batalkan
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>