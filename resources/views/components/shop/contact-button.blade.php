{{-- Tombol hubungi admin warung lewat WhatsApp --}}
@props(['text' => null])
@php
    $store = \App\Models\StoreSetting::current();
    $wa = preg_replace('/^0/', '62', preg_replace('/\D+/', '', (string) $store->whatsapp_number));
    $text = $text ?? rawurlencode("Halo Admin {$store->store_name}, saya mau bertanya.");
@endphp

<a
    href="https://wa.me/{{ $wa }}?text={{ $text }}"
    target="_blank"
    rel="noopener"
    {{ $attributes->merge(['class' => 'grid size-11 shrink-0 place-items-center rounded-full active:bg-base-200 hover:bg-base-200']) }}
    aria-label="Hubungi admin lewat WhatsApp"
    title="Hubungi admin"
>
    <x-shop.icon name="headset" class="size-6" />
</a>