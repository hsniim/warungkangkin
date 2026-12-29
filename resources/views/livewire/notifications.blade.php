@php
    $icons = [
        'order_confirmed' => ['check', 'bg-accent/10 text-primary'],
        'payment_paid' => ['cash', 'bg-accent/10 text-primary'],
        'order_packing' => ['box', 'bg-info/10 text-info'],
        'order_ready' => ['store', 'bg-primary text-primary-content'],
        'order_completed' => ['check', 'bg-accent/10 text-primary'],
        'order_cancelled' => ['x', 'bg-error/10 text-error'],
    ];
@endphp

<div>
    <x-shop.appbar title="Notifikasi" :back="$backUrl" :smart-back="true" max-class="lg:max-w-3xl">
        <x-shop.contact-button />
    </x-shop.appbar>

    <div class="mx-auto max-w-xl px-3 pb-6 pt-3 sm:px-0 lg:max-w-3xl">
        @if ($items->isEmpty())
            <div class="rounded-2xl bg-base-100 px-6 py-12 text-center">
                <span class="mx-auto mb-3 grid size-16 place-items-center rounded-full bg-base-200 text-base-content/50">
                    <x-shop.icon name="bell" class="size-8" />
                </span>
                <p class="font-extrabold">Belum ada notifikasi</p>
                <p class="mt-1 text-sm text-base-content/60">Kabar terbaru pesananmu akan muncul di sini.</p>
            </div>
        @else
            @if ($unread > 0)
                <div class="mb-2 flex items-center justify-between px-1">
                    <p class="text-xs font-semibold text-base-content/55">{{ $unread }} belum dibaca</p>
                    <button type="button" wire:click="markAllRead" class="cursor-pointer text-xs font-bold text-primary">Tandai semua dibaca</button>
                </div>
            @endif

            <ul class="divide-y divide-base-300 overflow-hidden rounded-2xl bg-base-100">
                @foreach ($items as $n)
                    @php
                        [$icon, $tone] = $icons[$n->type] ?? ['bell', 'bg-base-200 text-base-content/60'];
                    @endphp
                    <li wire:key="notif-{{ $n->id }}">
                        <button type="button" wire:click="open({{ $n->id }})" class="flex w-full cursor-pointer items-start gap-3 px-4 py-3 text-left transition active:bg-base-200 {{ $n->read_at ? '' : 'bg-accent/5' }}">
                            <span class="grid size-10 shrink-0 place-items-center rounded-full {{ $tone }}">
                                <x-shop.icon :name="$icon" class="size-5" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block text-[14px] leading-snug {{ $n->read_at ? 'font-semibold' : 'font-extrabold' }}">{{ $n->title }}</span>
                                <span class="mt-0.5 block text-[13px] leading-snug text-base-content/65">{{ $n->body }}</span>
                                <span class="mt-1 block text-xs text-base-content/45">{{ $n->created_at->locale('id')->diffForHumans() }}</span>
                            </span>
                            @unless ($n->read_at)
                                <span class="mt-1.5 size-2 shrink-0 rounded-full bg-error" aria-label="Belum dibaca"></span>
                            @endunless
                        </button>
                    </li>
                @endforeach
            </ul>

            @if ($hasMore)
                <div class="flex justify-center pt-5">
                    <button type="button" wire:click="loadMore" wire:loading.attr="disabled" wire:target="loadMore" class="shop-btn shop-btn-outline">
                        <span wire:loading.remove wire:target="loadMore">Muat lebih banyak</span>
                        <span wire:loading wire:target="loadMore" class="loading loading-spinner loading-sm"></span>
                    </button>
                </div>
            @endif
        @endif
    </div>
</div>