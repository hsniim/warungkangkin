{{-- Lembar verifikasi nomor lewat WhatsApp; dipakai di Checkout, Pesanan, dan Daftar. Komponen Livewire pemakai harus punya cancelPhoneVerification() dan checkPhoneVerification(). --}}
@props(['code', 'url'])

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
                <p class="mt-1 text-4xl font-extrabold tracking-[0.25em] text-primary" aria-label="Kode {{ $code }}">{{ $code }}</p>
            </div>

            <a href="{{ $url }}" target="_blank" rel="noopener" class="shop-btn shop-btn-primary w-full !h-14 text-base">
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