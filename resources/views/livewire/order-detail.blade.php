@php
    $isOnline = in_array($order->payment_method, ['qris', 'transfer'], true);
    $cancelled = $order->order_status === 'cancelled';
    $done = $order->order_status === 'completed';
    $total = 'Rp' . number_format($order->total_amount, 0, ',', '.');
    $needsPayment = $isOnline && $order->order_status === 'pending' && $order->payment_status === 'unpaid';

    // Tahapan pesanan untuk penanda progres
    $steps = $isOnline ? ['Bayar', 'Dicek', 'Dikemas', 'Siap', 'Selesai'] : ['Diterima', 'Dikemas', 'Siap', 'Selesai'];
    $current = match ($order->order_status) {
        'confirmed' => $isOnline ? 2 : 0,
        'packing' => $isOnline ? 2 : 1,
        'ready_for_pickup' => $isOnline ? 3 : 2,
        'completed' => count($steps) - 1,
        default => $order->payment_status === 'waiting_verification' ? 1 : 0,
    };

    $waAdmin = preg_replace('/^0/', '62', preg_replace('/\D+/', '', $storeSetting->whatsapp_number));
    $waAskMsg = urlencode("Halo Admin {$storeSetting->store_name}, saya ingin menanyakan pesanan dengan kode *{$order->order_code}* atas nama *{$order->customer_name}*.");
@endphp

<div @if (! in_array($order->order_status, ['completed', 'cancelled'], true)) wire:poll.15s @endif class="pb-28">
    <x-shop.appbar title="Detail pesanan" :back="route('orders.index')">
        <a href="https://wa.me/{{ $waAdmin }}?text={{ $waAskMsg }}" target="_blank" rel="noopener" class="grid size-11 place-items-center rounded-full active:bg-base-200" aria-label="Hubungi warung lewat WhatsApp">
            <x-shop.icon name="chat" class="size-6" />
        </a>
    </x-shop.appbar>

    <div class="mx-auto max-w-xl space-y-2 sm:space-y-3 sm:pt-3">
        {{-- Status + kode ambil --}}
        <section class="shop-block">
            <h2 class="text-lg font-extrabold leading-snug {{ $cancelled ? 'text-error' : 'text-primary' }}">{{ $statusDisplay['label'] }}</h2>
            <p class="mt-1 text-[13px] text-base-content/65">{{ $statusDisplay['desc'] }}</p>

            @unless ($cancelled)
                <ol class="mt-4 flex" aria-label="Progres pesanan">
                    @foreach ($steps as $i => $step)
                        <li class="relative flex-1 text-center" @if ($i === $current) aria-current="step" @endif>
                            @if ($i > 0)
                                <span class="absolute right-1/2 top-3 h-0.5 w-full -translate-y-1/2 {{ $i <= $current ? 'bg-accent' : 'bg-base-300' }}"></span>
                            @endif
                            <span class="relative z-10 mx-auto grid size-6 place-items-center rounded-full border-2 {{ $i < $current || $done ? 'border-accent bg-accent text-white' : ($i === $current ? 'border-accent bg-base-100 ring-4 ring-accent/15' : 'border-base-300 bg-base-100') }}">
                                @if ($i < $current || $done)
                                    <x-shop.icon name="check" class="size-3.5 [stroke-width:3]" />
                                @elseif ($i === $current)
                                    <span class="size-2 rounded-full bg-accent"></span>
                                @endif
                            </span>
                            <span class="mt-1.5 block text-[11px] {{ $i === $current ? 'font-extrabold' : 'font-medium text-base-content/55' }}">{{ $step }}</span>
                        </li>
                    @endforeach
                </ol>
            @endunless

            {{-- Kode nota bergaya tiket: ditunjukkan saat mengambil --}}
            <div class="relative mt-4 rounded-2xl {{ $cancelled ? 'bg-base-200' : 'bg-accent/10' }} px-4 py-3">
                <div class="flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xs text-base-content/60">{{ $cancelled || $done ? 'Kode nota' : 'Tunjukkan kode ini saat mengambil' }}</p>
                        <p class="text-xl font-extrabold tracking-wider">{{ $order->order_code }}</p>
                    </div>
                    <button type="button" x-on:click="warungCopy(@js($order->order_code), 'Kode nota')" class="grid size-11 shrink-0 cursor-pointer place-items-center rounded-full bg-base-100" aria-label="Salin kode nota">
                        <x-shop.icon name="copy" />
                    </button>
                </div>
                <div class="mt-3 flex justify-between gap-3 border-t-2 border-dashed border-base-content/15 pt-3 text-xs">
                    <span class="text-base-content/60">Jam ambil</span>
                    <span class="text-right font-bold">{{ $order->pickup_time_slot }}</span>
                </div>
            </div>

            {{-- Hitung mundur batas pembayaran --}}
            @if ($needsPayment && $order->expires_at)
                <div
                    wire:key="timer-{{ $order->expires_at->timestamp }}"
                    x-data="{
                        end: {{ $order->expires_at->timestamp * 1000 }},
                        left: '',
                        tick() {
                            const s = Math.max(0, Math.floor((this.end - Date.now()) / 1000));
                            const h = Math.floor(s / 3600), m = Math.floor(s / 60) % 60;
                            this.left = (h ? h + ' jam ' : '') + m + ' mnt ' + (s % 60) + ' dtk';
                        },
                        init() { this.tick(); this.timer = setInterval(() => this.tick(), 1000) },
                        destroy() { clearInterval(this.timer) }
                    }"
                    class="mt-3 flex items-center gap-2 rounded-xl bg-warning/15 px-3 py-2.5 text-[13px] text-warning-content"
                >
                    <x-shop.icon name="clock" />
                    <p>Bayar sebelum <strong>{{ $order->expires_at->timezone('Asia/Jakarta')->format('H:i') }} WIB</strong> <span wire:ignore x-show="left">(sisa <span x-text="left"></span>)</span></p>
                </div>
            @endif
        </section>

        {{-- Pembayaran QRIS / transfer --}}
        @if ($isOnline && ! $cancelled)
            <section class="shop-block space-y-3">
                <h2 class="shop-title">Pembayaran {{ $order->payment_method === 'qris' ? 'QRIS' : 'transfer bank' }}</h2>

                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-xs text-base-content/55">Total bayar</p>
                        <p class="text-2xl font-extrabold">{{ $total }}</p>
                    </div>
                    @if ($order->payment_status !== 'paid')
                        <button type="button" x-on:click="warungCopy('{{ (int) $order->total_amount }}', 'Nominal')" class="shop-btn shop-btn-quiet shop-btn-sm">
                            <x-shop.icon name="copy" class="size-4" /> Salin nominal
                        </button>
                    @endif
                </div>

                @if ($order->payment_status !== 'paid')
                    @if ($order->payment_method === 'qris' && $qrisAccount && $qrisAccount->qr_image_path)
                        <div class="rounded-2xl border border-base-300 p-3 text-center">
                            <img src="/storage/{{ ltrim($qrisAccount->qr_image_path, '/') }}" alt="QRIS {{ $storeSetting->store_name }}" class="mx-auto w-full max-w-64 bg-white">
                            <p class="mt-2 text-xs text-base-content/65">a.n. <strong>{{ $qrisAccount->account_holder }}</strong></p>
                        </div>
                    @elseif ($order->payment_method === 'transfer')
                        <div class="space-y-2">
                            @foreach ($bankAccounts as $bank)
                                <div wire:key="bank-{{ $bank->id }}" class="flex items-center justify-between gap-3 rounded-2xl border border-base-300 p-3">
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold">{{ $bank->provider_name }}</p>
                                        <p class="text-lg font-extrabold tabular-nums tracking-wide">{{ $bank->account_number }}</p>
                                        <p class="text-xs text-base-content/55">a.n. {{ $bank->account_holder }}</p>
                                    </div>
                                    <button type="button" x-on:click="warungCopy(@js($bank->account_number), 'Nomor rekening')" class="shop-btn shop-btn-outline shop-btn-sm">Salin</button>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endif

                @if ($order->payment_proof_path)
                    <div class="rounded-2xl bg-base-200 p-3">
                        <p class="mb-2 text-[13px] font-bold {{ $order->payment_status === 'paid' ? 'text-primary' : 'text-info' }}">
                            {{ $order->payment_status === 'paid' ? 'Pembayaran lunas' : 'Bukti terkirim, menunggu konfirmasi' }}
                        </p>
                        <img src="/storage/{{ ltrim($order->payment_proof_path, '/') }}" alt="Bukti pembayaran" class="max-h-56 w-full rounded-xl object-contain">
                    </div>
                @endif

                @if ($order->payment_status !== 'paid')
                    <form
                        wire:submit="uploadProof" novalidate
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
                        class="space-y-2.5"
                    >
                        <label class="flex cursor-pointer flex-col items-center gap-1.5 rounded-2xl border-2 border-dashed border-base-content/20 px-4 py-4 text-center has-focus-visible:border-accent">
                            @if ($paymentProof)
                                <img src="{{ $paymentProof->temporaryUrl() }}" alt="Pratinjau bukti" class="max-h-44 rounded-xl object-contain">
                                <span class="text-xs font-semibold text-primary">Ketuk untuk ganti foto</span>
                            @else
                                <x-shop.icon name="camera" class="size-7 text-primary" />
                                <span class="text-[13px] font-bold">{{ $order->payment_proof_path ? 'Ganti foto bukti bayar' : 'Pilih foto bukti bayar' }}</span>
                                <span class="text-xs text-base-content/55">Screenshot atau foto struk</span>
                            @endif
                            <input type="file" x-on:change="handleFile($event)" accept="image/*" class="sr-only">
                        </label>

                        <p x-cloak x-show="compressing" class="text-xs font-medium text-info">Mengecilkan ukuran foto...</p>
                        <p wire:loading wire:target="paymentProof" class="text-xs font-medium text-info">Mengunggah foto...</p>
                        @error('paymentProof') <p class="shop-error" data-error>{{ $message }}</p> @enderror

                        @if ($paymentProof || ! $order->payment_proof_path)
                            <button type="submit" wire:loading.attr="disabled" wire:offline.attr="disabled" x-bind:disabled="compressing" @disabled(! $paymentProof) class="shop-btn shop-btn-primary w-full">
                                <span wire:loading wire:target="uploadProof" class="loading loading-spinner loading-xs"></span>
                                Kirim bukti bayar
                            </button>
                        @endif
                    </form>
                @endif
            </section>
        @endif

        {{-- Ajakan ulasan setelah diambil --}}
        @if ($done)
            <section class="shop-block">
                <h2 class="shop-title">Beri ulasan</h2>
                <p class="mt-0.5 text-xs text-base-content/60">Ceritakan barang yang Anda terima. Ulasan membantu pembeli lain.</p>

                <div class="mt-1 divide-y divide-base-300">
                    @foreach ($order->items->unique('product_id') as $revItem)
                        @if ($revItem->product && $revItem->product->is_active)
                            @php $existingRev = $reviewedByProduct->get($revItem->product_id); @endphp
                            <div wire:key="rev-{{ $revItem->id }}" class="flex items-center justify-between gap-3 py-3">
                                <span class="min-w-0 truncate text-[13px] font-semibold">{{ $revItem->product_name_snapshot }}</span>
                                <a href="{{ route('products.show', ['product' => $revItem->product->slug, 'review_order' => $order->order_code]) }}#ulasan" wire:navigate class="shop-btn shop-btn-sm shrink-0 {{ $existingRev ? 'shop-btn-quiet' : 'shop-btn-outline' }}">
                                    {{ $existingRev ? 'Ubah (' . $existingRev->rating . '★)' : 'Ulas' }}
                                </a>
                            </div>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Rincian belanja --}}
        <section class="shop-block">
            <h2 class="shop-title">Rincian belanja</h2>

            <div class="mt-1 divide-y divide-base-300">
                @foreach ($order->items as $item)
                    <div wire:key="item-{{ $item->id }}" class="flex justify-between gap-3 py-3 text-[13px]">
                        <div class="min-w-0">
                            <p class="font-semibold">{{ $item->product_name_snapshot }}</p>
                            <p class="text-xs text-base-content/55">{{ $item->qty }} × {{ $item->unit_name_snapshot }}, Rp{{ number_format($item->unit_price, 0, ',', '.') }}</p>
                        </div>
                        <span class="shrink-0 font-bold">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </div>
                @endforeach
            </div>

            <dl class="space-y-2 border-t border-base-300 pt-3 text-[13px]">
                <div class="flex justify-between gap-4">
                    <dt class="text-base-content/55">Pemesan</dt>
                    <dd class="text-right font-semibold">{{ $order->customer_name }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-base-content/55">Pembayaran</dt>
                    <dd class="text-right font-semibold">{{ ['cod' => 'Tunai di warung', 'qris' => 'QRIS', 'transfer' => 'Transfer bank'][$order->payment_method] ?? $order->payment_method }}</dd>
                </div>
                @if ($order->notes)
                    <div class="flex justify-between gap-4">
                        <dt class="text-base-content/55">Catatan</dt>
                        <dd class="break-words text-right font-semibold">{{ $order->notes }}</dd>
                    </div>
                @endif
                <div class="flex items-center justify-between gap-4 pt-1">
                    <dt class="text-sm font-extrabold">Total</dt>
                    <dd class="text-base font-extrabold">{{ $total }}</dd>
                </div>
            </dl>
        </section>

        @if ($canSelfCancel)
            <div class="px-4 text-center">
                <button type="button" wire:click="$set('showCancelConfirmModal', true)" class="cursor-pointer py-3 text-[13px] font-bold text-error">Batalkan pesanan</button>
            </div>
        @endif
    </div>

    <div class="shop-bottombar">
        <div class="mx-auto flex max-w-xl gap-2.5">
            @if ($done || $cancelled)
                <button type="button" wire:click="reorder" wire:loading.attr="disabled" class="shop-btn shop-btn-primary flex-1">
                    <x-shop.icon name="repeat" /> Pesan lagi
                </button>
            @else
                <a href="https://wa.me/{{ $waAdmin }}?text={{ $waAskMsg }}" target="_blank" rel="noopener" class="shop-btn shop-btn-outline flex-1">
                    <x-shop.icon name="chat" /> Chat warung
                </a>
                @if ($storeSetting->maps_url)
                    <a href="{{ $storeSetting->maps_url }}" target="_blank" rel="noopener" class="shop-btn shop-btn-primary flex-1">
                        <x-shop.icon name="pin" /> Rute
                    </a>
                @endif
            @endif
        </div>
    </div>

    {{-- Konfirmasi pembatalan --}}
    @if ($showCancelConfirmModal)
        <div class="sheet" role="dialog" aria-modal="true">
            <div class="sheet-backdrop" wire:click="$set('showCancelConfirmModal', false)"></div>
            <div class="sheet-panel">
                <div class="sheet-handle"></div>
                <div class="p-5">
                    <h3 class="text-base font-extrabold">Batalkan pesanan {{ $order->order_code }}?</h3>
                    <p class="mt-1 text-[13px] text-base-content/65">Barang akan dikembalikan ke stok warung. Pembatalan tidak bisa diurungkan.</p>
                    <div class="mt-4 grid grid-cols-2 gap-2.5">
                        <button type="button" wire:click="$set('showCancelConfirmModal', false)" class="shop-btn shop-btn-quiet">Tidak jadi</button>
                        <button type="button" wire:click="cancelByCustomer" wire:loading.attr="disabled" class="shop-btn bg-error text-error-content">Ya, batalkan</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>