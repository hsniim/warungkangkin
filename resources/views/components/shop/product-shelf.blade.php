{{-- Rak produk geser horizontal (CSS murni, tanpa pustaka carousel) --}}
@props(['title', 'href', 'products', 'name' => 'rak'])

<section {{ $attributes->class(['pt-5']) }}>
    <div class="mb-2.5 flex items-baseline justify-between gap-3 px-4">
        <h2 class="shop-title truncate">{{ $title }}</h2>
        <a href="{{ $href }}" wire:navigate class="shrink-0 text-xs font-bold text-primary">Lihat semua ›</a>
    </div>

    <div class="no-scrollbar flex scroll-px-4 snap-x snap-mandatory gap-2.5 overflow-x-auto px-4 pb-1">
        @foreach ($products as $product)
            <x-shop.product-card :product="$product" wire:key="{{ $name }}-{{ $product->id }}" class="w-36 shrink-0 snap-start sm:w-40" />
        @endforeach
    </div>
</section>