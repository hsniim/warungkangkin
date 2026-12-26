{{-- Ajakan titip / tanya stok lewat WhatsApp warung. Tersembunyi bila nomor toko belum diatur admin. --}}
@props(['term' => ''])

@php
    $store = \App\Models\StoreSetting::current();
    $wa = \App\Support\PhoneNormalizer::toInternational((string) $store->whatsapp_number);
    // Nomor bawaan migrasi bukan nomor warung: jangan arahkan pembeli ke nomor asing
    $configured = $wa !== '' && $wa !== '6281234567890';
    $term = trim((string) $term);
    $text = $term !== ''
        ? "Halo {$store->store_name}, saya mencari \"{$term}\". Apakah ada atau bisa dititipkan?"
        : "Halo {$store->store_name}, saya mau titip atau tanya stok barang yang belum ada di aplikasi.";
@endphp

@if ($configured)
    <div {{ $attributes->class(['flex items-center gap-3 rounded-2xl border border-base-300 bg-base-100 p-3.5']) }}>
        <span class="grid size-11 shrink-0 place-items-center rounded-full bg-accent/12 text-primary">
            <x-shop.icon name="chat" class="size-6" />
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-extrabold leading-tight">Barang belum ketemu?</p>
            <p class="mt-0.5 text-xs leading-snug text-base-content/60">
                @if ($term !== '')
                    Tanya atau titip “{{ \Illuminate\Support\Str::limit($term, 30) }}” lewat WhatsApp.
                @else
                    Titip atau tanya stok lewat WhatsApp, kami kabari kalau ada.
                @endif
            </p>
        </div>
        <a href="https://wa.me/{{ $wa }}?text={{ rawurlencode($text) }}" target="_blank" rel="noopener" class="shop-btn shop-btn-outline shop-btn-sm shrink-0">Chat</a>
    </div>
@endif