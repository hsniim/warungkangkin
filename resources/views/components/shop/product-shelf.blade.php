{{-- Rak produk geser horizontal (CSS murni, tanpa pustaka carousel) --}}
@props(['title', 'href', 'products', 'name' => 'rak'])

<section {{ $attributes->class(['pt-5 lg:pt-7']) }}>
    <div class="mb-2.5 flex items-baseline lg:mb-3.5 justify-between gap-3 px-4">
        <h2 class="shop-title truncate">{{ $title }}</h2>
        <a href="{{ $href }}" wire:navigate class="shrink-0 text-xs font-bold text-primary">Lihat semua ›</a>
    </div>

    <div class="no-scrollbar flex scroll-px-4 snap-x snap-mandatory gap-2.5 overflow-x-auto px-4 pb-1 lg:grid lg:snap-none lg:grid-cols-5 lg:gap-3 lg:overflow-visible xl:grid-cols-6 lg:[&>:nth-child(n+7)]:hidden lg:max-xl:[&>:nth-child(6)]:hidden">
        @foreach ($products as $product)
            <x-shop.product-card :product="$product" wire:key="{{ $name }}-{{ $product->id }}" class="w-36 shrink-0 snap-start sm:w-40 lg:w-auto" />
        @endforeach
    </div>
</section>