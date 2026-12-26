{{-- Kartu produk bersama: dipakai Beranda, Produk, dan rak horizontal. Sertakan wire:key dari pemanggil. --}}
@props(['product'])

@php
    $defaultUnit = $product->units->firstWhere('is_default', true) ?? $product->units->first();
    $stockForUnit = ($defaultUnit && $defaultUnit->conversion_qty > 0)
        ? (int) floor($product->stock_qty / $defaultUnit->conversion_qty)
        : 0;
    $soldOut = $product->stock_qty <= 0;
    $url = route('products.show', ['product' => $product->slug]);
    $saving = app(\App\Services\ProductSavingsService::class)->bestFor($product->units);
@endphp

<article {{ $attributes->class(['flex flex-col overflow-hidden rounded-2xl border border-base-300 bg-base-100']) }}>
    <a href="{{ $url }}" wire:navigate class="flex flex-1 flex-col active:opacity-80">
        <div class="relative grid aspect-square place-items-center overflow-hidden bg-base-200">
            @if ($product->image_path)
                <img src="{{ asset('storage/' . $product->image_path) }}" alt="" class="size-full object-cover {{ $soldOut ? 'grayscale' : '' }}" loading="lazy" decoding="async">
            @else
                <span class="text-5xl {{ $soldOut ? 'opacity-40 grayscale' : '' }}">{{ $product->category->icon ?? '📦' }}</span>
            @endif

            @if ($soldOut)
                <span class="absolute inset-x-0 bottom-0 bg-black/65 py-1.5 text-center text-xs font-bold text-white">Stok habis</span>
            @endif
        </div>

        <div class="flex flex-1 flex-col px-2.5 pb-3 pt-2.5">
            <h3 class="line-clamp-2 min-h-[2.5em] text-[13px] font-medium leading-tight">{{ $product->name }}</h3>
            <p class="mt-1.5 text-base font-extrabold leading-tight">
                Rp{{ number_format($defaultUnit?->price ?? 0, 0, ',', '.') }}
            </p>
            <p class="mt-0.5 truncate text-[11px] text-base-content/55">
                per {{ $defaultUnit?->unit_name }}@if ($product->units->count() > 1), {{ $product->units->count() }} pilihan @endif
            </p>

            @if ($saving)
                <p class="mt-1 truncate text-[11px] font-bold text-primary">Hemat {{ $saving['percent'] }}% beli {{ $saving['unit']->unit_name }}</p>
            @endif

            <p class="mt-1.5 flex items-center gap-1 text-[11px] text-base-content/60">
                @if (! $soldOut && $stockForUnit > 0 && $stockForUnit <= 5)
                    <span class="font-bold text-error">Sisa {{ $stockForUnit }}</span>
                @elseif ($product->reviews_count > 0)
                    <x-shop.icon name="star" :filled="true" class="size-3.5 text-warning" />
                    <span class="font-semibold text-base-content/80">{{ number_format($product->reviews_avg_rating, 1, ',', '.') }}</span>
                @endif
                @if ($product->sold_count > 0)
                    <span class="ml-auto">Terjual {{ $product->sold_count }}</span>
                @endif
            </p>
        </div>
    </a>
</article>