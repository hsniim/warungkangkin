{{-- Tombol keranjang dengan jumlah barang yang ikut berubah tanpa muat ulang --}}
<button
    type="button"
    x-data
    x-on:click="$dispatch('open-cart')"
    data-open-cart
    {{ $attributes->merge(['class' => 'relative grid size-11 shrink-0 cursor-pointer place-items-center rounded-full active:bg-base-200']) }}
    aria-label="Buka keranjang"
>
    <x-shop.icon name="cart" class="size-6" />
    <span
        x-cloak
        x-show="$store.cart.n > 0"
        x-text="$store.cart.n > 99 ? '99+' : $store.cart.n"
        class="absolute right-0.5 top-1 grid h-[18px] min-w-[18px] place-items-center rounded-full border-2 border-base-100 bg-error px-1 text-[10px] font-extrabold text-error-content"
    ></span>
</button>