{{-- Navigasi bawah pembeli: Beranda, Produk, Keranjang, Akun (Pesanan ada di dalam Akun, badge = pesanan aktif) --}}
@props(['page', 'cartCount' => 0, 'isAdmin' => false, 'orderBadge' => 0])

@php
    $accountActive = in_array($page, ['customer.account', 'customer.profile', 'orders.index'], true);
    $item = fn (bool $active) => 'flex flex-col items-center justify-center gap-1 ' . ($active ? 'text-primary' : 'text-base-content/55');
@endphp

<nav
    class="fixed inset-x-0 bottom-0 z-30 border-t border-base-300 bg-base-100 md:hidden"
    style="padding-bottom: env(safe-area-inset-bottom)"
    aria-label="Navigasi utama"
>
    <div class="mx-auto grid h-16 max-w-xl grid-cols-4 text-[11px] font-semibold">
        <a href="{{ route('home') }}" wire:navigate class="{{ $item($page === 'home') }}" @if ($page === 'home') aria-current="page" @endif>
            <x-shop.icon name="home" class="size-6" :filled="$page === 'home'" />
            Beranda
        </a>

        <a href="{{ route('products.index') }}" wire:navigate class="{{ $item($page === 'products.index') }}" @if ($page === 'products.index') aria-current="page" @endif>
            <x-shop.icon name="grid" class="size-6" :filled="$page === 'products.index'" />
            Produk
        </a>

        <button
            type="button"
            x-data="{ n: {{ (int) $cartCount }} }"
            x-on:cart-updated.window="n = $event.detail.totalItems ?? 0"
            x-on:click="$dispatch('open-cart')"
            data-open-cart
            class="{{ $item(false) }} cursor-pointer"
        >
            <span class="relative">
                <x-shop.icon name="cart" class="size-6" />
                <span x-cloak x-show="n > 0" x-text="n > 99 ? '99+' : n" class="absolute -right-2.5 -top-1.5 grid h-[18px] min-w-[18px] place-items-center rounded-full border-2 border-base-100 bg-error px-1 text-[10px] font-extrabold text-error-content"></span>
            </span>
            Keranjang
        </button>

        <a
            href="{{ $isAdmin ? route('admin.orders') : route('customer.account') }}"
            @if (! $isAdmin) wire:navigate @endif
            class="{{ $item($accountActive) }}"
            @if ($accountActive) aria-current="page" @endif
            @if (! $isAdmin && $orderBadge > 0)
                x-data="{
                    timer: null,
                    async refresh() {
                        if (document.hidden || !navigator.onLine) return;
                        try {
                            const res = await fetch('{{ route('customer.badge') }}', { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                            if (!res.ok) return;
                            const { total } = await res.json();
                            const el = this.$el.querySelector('[data-order-badge]');
                            if (!el) return;
                            if (total > 0) { el.textContent = total > 99 ? '99+' : total; } else { el.remove(); clearInterval(this.timer); }
                        } catch (e) {}
                    },
                }"
                x-init="timer = setInterval(() => refresh(), 60000)"
                x-on:visibilitychange.document="if (!document.hidden) refresh()"
                x-on:livewire:navigating.document="clearInterval(timer)"
            @endif
            @if ($orderBadge > 0) aria-label="{{ $isAdmin ? 'Admin' : 'Akun' }}, {{ $orderBadge }} pesanan aktif" @endif
        >
            <span class="relative">
                <x-shop.icon name="user" class="size-6" :filled="$accountActive" />
                @if ($orderBadge > 0)
                    <span data-order-badge class="absolute -right-2.5 -top-1.5 grid h-[18px] min-w-[18px] place-items-center rounded-full border-2 border-base-100 bg-error px-1 text-[10px] font-extrabold text-error-content">{{ $orderBadge > 99 ? '99+' : $orderBadge }}</span>
                @endif
            </span>
            {{ $isAdmin ? 'Admin' : 'Akun' }}
        </a>
    </div>
</nav>