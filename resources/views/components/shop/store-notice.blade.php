{{-- Pemberitahuan warung tutup: mengambang di atas semua elemen halaman. Bisa ditutup dengan X dan
     muncul lagi setiap pindah halaman. --}}
@props(['info' => []])

@php
    $message = $info['status_banner'] ?? '';
    $title = ! empty($info['is_temporarily_closed'])
        ? 'Warung tutup sementara'
        : (str_starts_with($message, 'Warung buka pukul') ? 'Warung belum buka' : 'Warung sudah tutup');
@endphp

@if (filled($message))
    <div class="pointer-events-none fixed inset-x-0 top-0 z-[65] px-3 pt-[max(0.75rem,env(safe-area-inset-top))]">
        <div
            x-data="{ show: true }"
            x-show="show"
            x-transition:enter="transition duration-300 ease-out"
            x-transition:enter-start="-translate-y-4 opacity-0"
            x-transition:leave="transition duration-200 ease-in"
            x-transition:leave-end="-translate-y-4 opacity-0"
            role="alert"
            class="pointer-events-auto mx-auto flex max-w-md items-start gap-3 rounded-2xl bg-warning p-3 pr-2 text-warning-content shadow-2xl ring-1 ring-black/10"
        >
            <span class="grid size-11 shrink-0 place-items-center rounded-full bg-base-100 text-warning-content shadow-sm">
                <x-shop.icon name="megaphone" class="size-6" />
            </span>
            <div class="min-w-0 flex-1 py-0.5">
                <p class="text-[15px] font-extrabold leading-tight">{{ $title }}</p>
                <p class="mt-1 text-[13px] font-medium leading-snug">{{ $message }}</p>
            </div>
            <button type="button" x-on:click="show = false" class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-full active:bg-black/10" aria-label="Tutup pemberitahuan">
                <x-shop.icon name="x" class="size-5" />
            </button>
        </div>
    </div>
@endif