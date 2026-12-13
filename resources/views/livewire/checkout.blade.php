@php
    $payLabels = ['cod' => 'Bayar di warung (tunai)', 'qris' => 'QRIS', 'transfer' => 'Transfer bank'];
    $total = 'Rp' . number_format($cart['total_amount'], 0, ',', '.');
@endphp

<div class="pb-28">
    <x-shop.appbar :title="$mode === 'express' ? 'Beli langsung' : 'Checkout'" :back="route('home')" />

    <div class="mx-auto max-w-xl space-y-2 sm:space-y-3 sm:pt-3">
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

                <div class="mt-3 grid grid-cols-2 gap-2">
                    @foreach ($slotInfo['slots'] as $slot)
                        <label
                            wire:key="slot-{{ $slot }}"
                            class="flex min-h-11 cursor-pointer items-center justify-center rounded-xl border border-base-300 px-2 py-2 text-center text-[13px] font-semibold transition has-checked:border-accent has-checked:bg-accent/10 has-checked:text-primary has-checked:ring-1 has-checked:ring-accent has-focus-visible:outline-2 has-focus-visible:outline-accent {{ str_starts_with($slot, 'Secepatnya') ? 'col-span-2' : '' }}"
                        >
                            <input type="radio" wire:model="pickup_time_slot" value="{{ $slot }}" class="sr-only">
                            {{ $slot }}
                        </label>
                    @endforeach
                </div>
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
                                    <span class="block text-xs font-medium text-error">Hanya untuk belanja sampai Rp{{ number_format($availability['max_cod'], 0, ',', '.') }}</span>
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
        <div class="sheet" role="dialog" aria-modal="true">
            <div class="sheet-backdrop" wire:click="$set('showConfirmModal', false)"></div>
            <div class="sheet-panel">
                <div class="sheet-handle"></div>
                <div class="overflow-y-auto p-5">
                    <h3 class="text-base font-extrabold">Sudah benar semua?</h3>

                    <dl class="mt-3 divide-y divide-base-300 text-[13px]">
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

                    <div class="mt-3 grid grid-cols-2 gap-2.5">
                        <button type="button" wire:click="$set('showConfirmModal', false)" class="shop-btn shop-btn-quiet">Periksa lagi</button>
                        <button type="button" wire:click="placeOrder" wire:loading.attr="disabled" wire:target="placeOrder" class="shop-btn shop-btn-primary">
                            <span wire:loading wire:target="placeOrder" class="loading loading-spinner loading-xs"></span>
                            Ya, pesan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>