{{--
    Banner bergulir responsif (CSS scroll-snap, tanpa pustaka). Rasio 12:5 di semua ukuran layar.
    Tanpa banner: di produksi disembunyikan; di lokal tampil kotak contoh agar tata letaknya bisa dilihat.
--}}
@props(['banners' => [], 'storeName' => 'Warung Kangkin'])

@php
    $count = count($banners);
    $showPlaceholder = $count === 0 && ! app()->isProduction();
@endphp

@if ($count > 0)
    <section
        {{ $attributes->class(['px-4 pt-3']) }}
        aria-roledescription="carousel"
        aria-label="Promo {{ $storeName }}"
        x-data="{
            i: 0,
            n: {{ $count }},
            timer: null,
            go(k) {
                const track = this.$refs.track;
                this.i = (k + this.n) % this.n;
                track.scrollTo({ left: track.clientWidth * this.i, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            },
            sync() { const t = this.$refs.track; this.i = Math.round(t.scrollLeft / t.clientWidth); },
            play() {
                if (this.n < 2 || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                this.stop();
                this.timer = setInterval(() => { if (!document.hidden) this.go(this.i + 1); }, 5000);
            },
            stop() { clearInterval(this.timer); },
        }"
        x-init="play()"
        x-on:mouseenter="stop()"
        x-on:mouseleave="play()"
        x-on:touchstart.passive="stop()"
        x-on:touchend.passive="play()"
        x-on:livewire:navigating.window="stop()"
    >
        <div class="relative overflow-hidden rounded-2xl bg-base-200">
            <div x-ref="track" x-on:scroll.debounce.80ms="sync()" class="no-scrollbar flex snap-x snap-mandatory overflow-x-auto scroll-smooth">
                @foreach ($banners as $banner)
                    @php($tag = $banner['href'] ? 'a' : 'div')
                    <{{ $tag }}
                        wire:key="banner-{{ $loop->index }}"
                        @if ($banner['href']) href="{{ $banner['href'] }}" @if (str_starts_with($banner['href'], '/')) wire:navigate @else target="_blank" rel="noopener" @endif @endif
                        role="group"
                        aria-roledescription="slide"
                        aria-label="{{ $loop->iteration }} dari {{ $count }}"
                        class="block aspect-[12/5] w-full shrink-0 snap-center md:aspect-auto md:h-52 lg:h-60 xl:h-72"
                    >
                        <img
                            src="{{ $banner['src'] }}"
                            alt="{{ $banner['alt'] }}"
                            class="size-full object-cover"
                            width="1600" height="667"
                            decoding="async"
                            @if ($loop->first) fetchpriority="high" @else loading="lazy" @endif
                            draggable="false"
                        >
                    </{{ $tag }}>
                @endforeach
            </div>

            @if ($count > 1)
                {{-- Panah hanya untuk layar lebar dengan mouse; di ponsel cukup digeser --}}
                <button type="button" x-on:click="go(i - 1); play()" class="absolute left-3 top-1/2 hidden size-10 -translate-y-1/2 cursor-pointer place-items-center rounded-full bg-base-100/90 shadow-md transition hover:bg-base-100 md:grid" aria-label="Banner sebelumnya">
                    <x-shop.icon name="chevron" class="size-5 rotate-180" />
                </button>
                <button type="button" x-on:click="go(i + 1); play()" class="absolute right-3 top-1/2 hidden size-10 -translate-y-1/2 cursor-pointer place-items-center rounded-full bg-base-100/90 shadow-md transition hover:bg-base-100 md:grid" aria-label="Banner berikutnya">
                    <x-shop.icon name="chevron" class="size-5" />
                </button>

                <div class="absolute inset-x-0 bottom-2 flex justify-center gap-1.5">
                    @foreach ($banners as $banner)
                        <button
                            type="button"
                            x-on:click="go({{ $loop->index }}); play()"
                            class="h-1.5 cursor-pointer rounded-full bg-white/70 shadow transition-all"
                            :class="i === {{ $loop->index }} ? 'w-5 !bg-white' : 'w-1.5'"
                            aria-label="Tampilkan banner {{ $loop->iteration }}"
                        ></button>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@elseif ($showPlaceholder)
    <section {{ $attributes->class(['px-4 pt-3']) }} aria-label="Contoh tempat banner">
        <div class="grid aspect-[12/5] w-full place-items-center rounded-2xl md:aspect-auto md:h-52 lg:h-60 xl:h-72 border-2 border-dashed border-accent/40 bg-accent/5 px-4 text-center">
            <div>
                <p class="text-sm font-extrabold text-primary">Tempat banner promo</p>
                <p class="mt-1 text-xs text-base-content/60">1600 × 667 px (rasio 12:5). Daftarkan gambar di config/warung.php, bagian banners.</p>
            </div>
        </div>
    </section>
@endif