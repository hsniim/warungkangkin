{{-- Tombol notifikasi dengan jumlah yang belum dibaca; diperbarui berkala selagi halaman terbuka --}}
@php
    $service = app(\App\Services\NotificationService::class);
    $unread = $service->unreadCount();
    $poll = $service->hasRecipient();
@endphp

<a
    href="{{ route('notifications.index') }}"
    wire:navigate
    @if ($poll)
        x-data="{
            n: {{ $unread }},
            timer: null,
            async refresh() {
                if (document.hidden || !navigator.onLine) return;
                try {
                    const res = await fetch('{{ route('customer.badge') }}', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                    if (res.ok) this.n = (await res.json()).notifications ?? 0;
                } catch (e) {}
            },
        }"
        x-init="timer = setInterval(() => refresh(), 60000)"
        x-on:visibilitychange.document="if (!document.hidden) refresh()"
        x-on:livewire:navigating.document="clearInterval(timer)"
    @else
        x-data="{ n: 0 }"
    @endif
    {{ $attributes->merge(['class' => 'relative grid size-11 shrink-0 place-items-center rounded-full active:bg-base-200 hover:bg-base-200']) }}
    aria-label="Notifikasi"
    title="Notifikasi"
>
    <x-shop.icon name="bell" class="size-6" />
    <span
        x-cloak
        x-show="n > 0"
        x-text="n > 99 ? '99+' : n"
        class="absolute right-0.5 top-1 grid h-[18px] min-w-[18px] place-items-center rounded-full border-2 border-base-100 bg-error px-1 text-[10px] font-extrabold text-error-content"
    ></span>
</a>