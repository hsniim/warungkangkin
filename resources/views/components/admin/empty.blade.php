@props(['icon', 'title', 'text' => null])

<div {{ $attributes->merge(['class' => 'rounded-2xl border border-base-300 bg-base-100 px-6 py-12 text-center']) }}>
    <span class="mx-auto mb-3 grid size-16 place-items-center rounded-full bg-accent/10 text-primary">
        <x-shop.icon :name="$icon" class="size-8" />
    </span>
    <p class="font-extrabold">{{ $title }}</p>
    @if ($text)
        <p class="mt-1 text-sm text-base-content/60">{{ $text }}</p>
    @endif
    {{ $slot }}
</div>