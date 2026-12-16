@php
    $payLabels = ['cod' => 'Bayar di warung (tunai)', 'qris' => 'QRIS', 'transfer' => 'Transfer bank'];
    $total = 'Rp' . number_format($cart['total_amount'], 0, ',', '.');
@endphp

<div class="pb-28">
    <x-shop.appbar :title="$mode === 'express' ? 'Beli langsung' : 'Checkout'" :back="route('home')" />

    <div class="mx-auto max-w-xl space-y-2 sm:space-y-3 sm:pt-3">
        {{-- Hasil dari tautan balik WhatsApp --}}
        @if (session('success'))
            <div role="status" class="flex gap-2.5 bg-accent/10 px-4 py-3 text-[13px] font-semibold text-primary sm:rounded-2xl">
                <x-shop.icon name="check" />
                <p>{{ session('success') }}</p>
            </div>
        @endif
        @if (session('error'))
            <div role="alert" class="flex gap-2.5 bg-error/10 px-4 py-3 text-[13px] font-semibold text-error sm:rounded-2xl">
                <x-shop.icon name="alert" />
                <p>{{ session('error') }}</p>
            </div>
        @endif

        {{-- Peringatan perubahan harga / stok --}}
        @if (! empty($cartWarnings))
            <div class="flex gap-2.5 bg-warning/15 px-4 py-3 text-[13px] text-warning-content sm:rounded-2xl">
                <x-shop.icon name="alert" />
                <div>
                    <p class="font-extrabold">Daftar belanja disesuaikan</p>
                    <ul class="mt-1 space-y-0.5">
                        @foreach ($cartWarnings as $warn)
                            <li>{{ $warn }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        {{-- Lokasi pengambilan --}}
        <section class="shop-block flex items-start gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-accent/12 text-primary"><x-shop.icon name="pin" /></span>
            <div class="min-w-0 flex-1">
                <p class="text-[13px] font-extrabold">Ambil di {{ $storeSetting->store_name }}</p>
                <p class="mt-0.5 text-xs leading-relaxed text-base-content/65">{{ $storeSetting->address }}</p>
            </div>
            @if ($storeSetting->maps_url)
                <a href="{{ $storeSetting->maps_url }}" target="_blank" rel="noopener" class="shrink-0 py-1 text-[13px] font-bold text-primary">Peta</a>
            @endif
        </section>

        <form id="checkout-form" wire:submit="reviewBeforeOrder" class="space-y-2 sm:space-y-3" novalidate>
            {{-- Data pengambil --}}
            <section class="shop-block space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="shop-title">Data pengambil</h2>
                    @guest
                        <a href="{{ route('customer.login', ['redirect' => 'checkout']) }}" wire:navigate class="text-[13px] font-bold text-primary">Masuk akun</a>
                    @else
                        <span class="truncate text-xs text-base-content/55">Terisi dari akun Anda</span>
                    @endguest
                </div>

                <div>
                    <label for="customer_name" class="shop-label">Nama pemesan</label>
                    <input id="customer_name" type="text" wire:model="customer_name" autocomplete="name" placeholder="Contoh: Ibu Siti" class="shop-input">
                    @error('customer_name') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="customer_phone" class="shop-label">Nomor WhatsApp</label>
                    <input id="customer_phone" type="tel" inputmode="tel" wire:model="customer_phone" autocomplete="tel" placeholder="081234567890" class="shop-input">
                    @error('customer_phone') <p class="shop-error" data-error>{{ $message }}</p> @enderror

                    @if ($waGatewayAvailable)
                        @if ($isPhoneVerified)
                            <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-accent/12 px-3 py-1 text-xs font-bold text-primary">
                                <x-shop.icon name="check" class="size-3.5" /> Nomor Terverifikasi
                            </p>
                        @else
                            <button type="button" wire:click="startPhoneVerification" wire:loading.attr="disabled" wire:target="startPhoneVerification" class="shop-btn shop-btn-outline mt-2 w-full">
                                <span wire:loading wire:target="startPhoneVerification" class="loading loading-spinner loading-xs"></span>
                                <x-shop.icon name="chat" class="size-5" />
                                Verifikasi lewat WhatsApp
                            </button>
                            <p class="mt-1.5 text-xs leading-relaxed text-base-content/55">
                                @if (! $availability['can_cod'])
                                    Belanja ini melebihi batas bayar di warung untuk nomor yang belum terverifikasi. Setelah verifikasi, batas bayar di warung menjadi lebih besar.
                                @else
                                    Opsional. Nomor yang sudah terverifikasi boleh bayar di warung dengan belanja lebih besar.
                                @endif
                            </p>
                        @endif
                    @endif
                </div>

                <div>
                    <label for="notes" class="shop-label">Catatan <span class="font-normal text-base-content/50">(opsional)</span></label>
                    <input id="notes" type="text" wire:model="notes" maxlength="300" placeholder="Misal: telur dipisah kantongnya" class="shop-input">
                    @error('notes') <p class="shop-error" data-error>{{ $message }}</p> @enderror
                </div>
            </section>

            {{-- Jam ambil: pilihan sekali ketuk --}}
            <fieldset class="shop-block">
                <legend class="sr-only">Jam ambil</legend>
                <h2 class="shop-title" aria-hidden="true">Jam ambil</h2>

                @if (! empty($slotInfo['status_banner']))
                    <p class="mt-2 rounded-xl bg-warning/15 px-3 py-2 text-xs font-medium text-warning-content">{{ $slotInfo['status_banner'] }}</p>
                @endif

                @php
                    // Semua rentang 2 jam sesuai jam operasional ditampilkan.
                    // Yang boleh dipilih tetap ditentukan PickupSlotService lewat $slotInfo['slots'].
                    $ranges = [];
                    $cursor = \Carbon\Carbon::createFromFormat('H:i', substr($storeSetting->open_time, 0, 5));
                    $closing = \Carbon\Carbon::createFromFormat('H:i', substr($storeSetting->close_time, 0, 5));
                    while ($cursor->lt($closing)) {
                        $end = $cursor->copy()->addHours(2)->min($closing);
                        $ranges[] = $cursor->format('H:i') . ' - ' . $end->format('H:i');
                        $cursor->addHours(2);
                    }

                    $asap = collect($slotInfo['slots'])->first(fn ($s) => str_starts_with($s, 'Secepatnya'));
                    $hasTomorrow = collect($slotInfo['slots'])->contains(fn ($s) => str_starts_with($s, 'Besok'));
                    $days = $hasTomorrow ? ['Hari ini', 'Besok'] : ['Hari ini'];
                    $slotClass = 'flex min-h-12 flex-col items-center justify-center rounded-xl border px-2 py-1.5 text-center text-[13px] font-semibold tabular-nums transition';
                    $slotOn = 'cursor-pointer border-base-300 has-checked:border-accent has-checked:bg-accent/10 has-checked:text-primary has-checked:ring-1 has-checked:ring-accent has-focus-visible:outline-2 has-focus-visible:outline-accent';
                @endphp

                @if ($asap)
                    <label wire:key="slot-asap" class="{{ $slotClass }} {{ $slotOn }} mt-3">
                        <input type="radio" wire:model="pickup_time_slot" value="{{ $asap }}" class="sr-only">
                        {{ $asap }}
                    </label>
                @endif

                @foreach ($days as $day)
                    <p class="mb-1.5 mt-3 text-xs font-bold text-base-content/55">{{ $day }}</p>
                    <div class="grid grid-cols-2 gap-2 sm:grid-cols-4">
                        @foreach ($ranges as $range)
                            @php
                                $value = "{$day}, {$range}";
                                $open = in_array($value, $slotInfo['slots'], true);
                            @endphp
                            <label wire:key="slot-{{ $value }}" class="{{ $slotClass }} {{ $open ? $slotOn : 'cursor-not-allowed border-dashed border-base-300 bg-base-200/60 text-base-content/35' }}">
                                <input type="radio" wire:model="pickup_time_slot" value="{{ $value }}" class="sr-only" @disabled(! $open)>
                                {{ $range }}
                                @unless ($open)
                                    <span class="text-[10px] font-medium leading-none">{{ $slotInfo['is_temporarily_closed'] ? 'Tutup' : 'Sudah lewat' }}</span>
                                @endunless
                            </label>
                        @endforeach
                    </div>
                @endforeach
                @error('pickup_time_slot') <p class="shop-error" data-error>{{ $message }}</p> @enderror
            </fieldset>

            {{-- Metode pembayaran --}}
            <fieldset class="shop-block">
                <legend class="sr-only">Metode pembayaran</legend>
                <h2 class="shop-title" aria-hidden="true">Pembayaran</h2>

                <div class="mt-1 divide-y divide-base-300">
                    @php
                        $methods = [
                            ['cod', 'cash', $payLabels['cod'], 'Bayar saat mengambil belanjaan', ! $availability['can_cod']],
                        ];
                        if ($availability['has_qris']) {
                            $methods[] = ['qris', 'qr', 'QRIS', 'GoPay, OVO, DANA, ShopeePay, m-banking', false];
                        }
                        if ($availability['has_transfer']) {
                            $methods[] = ['transfer', 'bank', 'Transfer bank', 'Transfer ke rekening warung', false];
                        }
                    @endphp

                    @foreach ($methods as [$value, $icon, $label, $hint, $disabled])
                        <label wire:key="pay-{{ $value }}" class="flex items-center gap-3 py-3.5 {{ $disabled ? 'cursor-not-allowed' : 'cursor-pointer' }}">
                            <x-shop.icon :name="$icon" class="size-6 {{ $disabled ? 'opacity-35' : 'text-primary' }}" />
                            <span class="min-w-0 flex-1">
                                <span class="block text-sm font-bold {{ $disabled ? 'opacity-45' : '' }}">{{ $label }}</span>
                                @if ($disabled)
                                    <span class="block text-xs font-medium text-error">
                                        Hanya untuk belanja sampai Rp{{ number_format($availability['max_cod'], 0, ',', '.') }}
                                        @if ($waGatewayAvailable && ! $isPhoneVerified)
                                            <span class="block font-normal">Verifikasi nomor WhatsApp untuk batas yang lebih besar.</span>
                                        @endif
                                    </span>
                                @else
                                    <span class="block text-xs text-base-content/55">{{ $hint }}</span>
                                @endif
                            </span>
                            <input type="radio" wire:model.live="payment_method" value="{{ $value }}" @disabled($disabled) class="radio radio-primary radio-sm">
                        </label>
                    @endforeach
                </div>
            </fieldset>

            {{-- Ringkasan --}}
            <section class="shop-block">
                <h2 class="shop-title">Ringkasan belanja</h2>

                <div class="mt-1 divide-y divide-base-300">
                    @foreach ($cart['items'] as $item)
                        <div wire:key="sum-{{ $item['unit_id'] }}" class="flex justify-between gap-3 py-3 text-[13px]">
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $item['product_name'] }}</p>
                                <p class="text-xs text-base-content/55">{{ $item['qty'] }} × {{ $item['unit_name'] }}</p>
                            </div>
                            <span class="shrink-0 font-bold">Rp{{ number_format($item['subtotal'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>

                <div class="flex items-center justify-between border-t border-base-300 pt-3">
                    <span class="text-sm font-bold">Total ({{ $cart['total_items'] }} barang)</span>
                    <span class="text-base font-extrabold">{{ $total }}</span>
                </div>
            </section>
        </form>
    </div>

    <div class="shop-bottombar">
        <div class="mx-auto flex max-w-xl items-center gap-4">
            <div class="min-w-0 flex-1">
                <p class="text-xs text-base-content/60">Total bayar</p>
                <p class="text-lg font-extrabold leading-tight">{{ $total }}</p>
            </div>
            <button type="submit" form="checkout-form" wire:loading.attr="disabled" wire:offline.attr="disabled" class="shop-btn shop-btn-primary min-w-44">
                <span wire:loading wire:target="reviewBeforeOrder" class="loading loading-spinner loading-xs"></span>
                Buat pesanan
            </button>
        </div>
    </div>

    {{-- Konfirmasi sebelum membuat pesanan --}}
    @if ($showConfirmModal)
        <div class="sheet" role="dialog" aria-modal="true" x-data x-trap.noscroll="true" data-modal>
            <div class="sheet-backdrop" wire:click="$set('showConfirmModal', false)"></div>
            <div class="sheet-panel">
                <div class="sheet-handle"></div>
                <div class="sheet-head">
                    <h3 class="sheet-title min-w-0 flex-1">Sudah benar semua?</h3>
                    <button type="button" wire:click="$set('showConfirmModal', false)" class="shop-iconbtn" aria-label="Tutup">
                        <x-shop.icon name="x" />
                    </button>
                </div>
                <div class="sheet-body !py-2">
                    <dl class="divide-y divide-base-300 text-[13px]">
                        @foreach ([
                            'Pemesan' => $customer_name,
                            'WhatsApp' => $customer_phone,
                            'Jam ambil' => $pickup_time_slot,
                            'Pembayaran' => $payLabels[$payment_method] ?? $payment_method,
                            'Jumlah barang' => $cart['total_items'],
                        ] as $label => $value)
                            <div class="flex justify-between gap-4 py-2.5">
                                <dt class="text-base-content/55">{{ $label }}</dt>
                                <dd class="text-right font-bold">{{ $value }}</dd>
                            </div>
                        @endforeach
                        <div class="flex items-center justify-between gap-4 py-2.5">
                            <dt class="font-bold">Total</dt>
                            <dd class="text-lg font-extrabold text-primary">{{ $total }}</dd>
                        </div>
                    </dl>

                </div>
                <div class="sheet-foot">
                    <button type="button" wire:click="$set('showConfirmModal', false)" class="shop-btn shop-btn-quiet">Periksa lagi</button>
                    <button type="button" wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder" class="shop-btn shop-btn-primary">
                        <span wire:loading wire:target="placeOrder" class="loading loading-spinner loading-xs"></span>
                        Ya, pesan
                    </button>
                </div>
            </div>
        </div>
    @endif
    {{-- Modal verifikasi nomor lewat WhatsApp --}}
    @if ($showVerificationModal)
        <div
            class="sheet"
            role="dialog"
            aria-modal="true"
            aria-label="Verifikasi nomor WhatsApp"
            wire:poll.3s="checkPhoneVerification"
            x-data
            x-trap.noscroll="true"
            x-on:keydown.escape.window="$wire.cancelPhoneVerification()"
            data-modal
        >
            <div class="sheet-backdrop" wire:click="cancelPhoneVerification"></div>

            <div class="sheet-panel">
                <div class="sheet-handle"></div>
                <div class="sheet-head">
                    <h2 class="sheet-title min-w-0 flex-1">Verifikasi nomor WhatsApp</h2>
                    <button type="button" wire:click="cancelPhoneVerification" class="shop-iconbtn" aria-label="Tutup">
                        <x-shop.icon name="x" />
                    </button>
                </div>

                <div class="sheet-body space-y-4">
                    <ol class="space-y-3 text-[15px] leading-snug">
                        @foreach ([
                            'Ketuk tombol hijau <b>Buka WhatsApp &amp; Kirim Kode</b> di bawah.',
                            'Di aplikasi WhatsApp, tekan tombol <b>Kirim</b> (panah hijau).',
                            'Ketuk tautan balasan dari Warung Kangkin, atau kembali ke halaman ini.',
                        ] as $i => $step)
                            <li class="flex items-start gap-3">
                                <span class="grid size-8 shrink-0 place-items-center rounded-full bg-primary text-sm font-extrabold text-primary-content">{{ $i + 1 }}</span>
                                <span class="pt-1">{!! $step !!}</span>
                            </li>
                        @endforeach
                    </ol>

                    <div class="rounded-2xl bg-base-200 px-4 py-3 text-center">
                        <p class="text-xs font-semibold text-base-content/60">Kode verifikasi kamu</p>
                        <p class="mt-1 text-4xl font-extrabold tracking-[0.25em] text-primary" aria-label="Kode {{ $verificationCode }}">{{ $verificationCode }}</p>
                    </div>

                    <a href="{{ $verificationWaUrl }}" target="_blank" rel="noopener" class="shop-btn shop-btn-primary w-full !h-14 text-base">
                        <x-shop.icon name="chat" class="size-6" />
                        Buka WhatsApp &amp; Kirim Kode
                    </a>

                    <p class="flex items-center justify-center gap-2 text-xs text-base-content/55">
                        <span class="loading loading-spinner loading-xs"></span>
                        Menunggu pesan dari WhatsApp kamu. Isian dan keranjang tetap aman.
                    </p>
                </div>

                <div class="sheet-foot">
                    <button type="button" wire:click="cancelPhoneVerification" class="shop-btn shop-btn-quiet">Batal</button>
                </div>
            </div>
        </div>
    @endif
</div>