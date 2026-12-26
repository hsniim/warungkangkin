{{-- Bar atas halaman pembeli: tombol kembali, judul, dan aksi opsional --}}
@props(['title', 'back' => null, 'subtitle' => null, 'smartBack' => true])

<header {{ $attributes->merge(['class' => 'sticky top-0 z-30 border-b border-base-300 bg-base-100']) }}>
    <div class="mx-auto flex h-14 max-w-xl items-center gap-1 px-2">
        @if ($back)
            <a href="{{ $back }}" wire:navigate @if ($smartBack) data-smart-back @endif class="grid size-11 shrink-0 place-items-center rounded-full active:bg-base-200" aria-label="Kembali">
                <x-shop.icon name="back" class="size-6" />
            </a>
        @else
            <span class="w-2"></span>
        @endif

        <div class="min-w-0 flex-1">
            <h1 class="truncate text-base font-extrabold leading-tight">{{ $title }}</h1>
            @if ($subtitle)
                <p class="truncate text-xs text-base-content/60">{{ $subtitle }}</p>
            @endif
        </div>

        {{ $slot }}
    </div>
</header>