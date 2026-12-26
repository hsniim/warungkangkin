<div class="space-y-3">
    <div class="admin-toolbar space-y-2 lg:flex lg:flex-wrap lg:items-center lg:justify-between lg:gap-3 lg:space-y-0">
        @php
            $reviewStatus = ['all' => 'Semua', 'flagged' => 'Perlu dicek (' . $flaggedCount . ')', 'approved' => 'Tayang', 'hidden' => 'Disembunyikan'];
            $reviewOptions = collect($reviewStatus)->map(fn ($label, $key) => [
                'label' => $label,
                'click' => "\$wire.\$set('statusFilter', '" . $key . "')",
                'active' => $statusFilter === $key,
                'default' => $key === 'all',
            ])->values();
        @endphp
        <x-shop.dropdown label="Status" title="Status ulasan" :options="$reviewOptions" />
        <label class="flex h-11 items-center gap-2.5 rounded-full border border-base-300 bg-base-100 px-4 focus-within:border-accent lg:h-10 lg:w-96 lg:rounded-lg">
            <span class="sr-only">Cari ulasan</span>
            <x-shop.icon name="search" class="text-base-content/50" />
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Nama pembeli, produk, atau isi ulasan" class="min-w-0 flex-1 bg-transparent text-base outline-none">
        </label>
    </div>

    <div class="grid grid-cols-1 items-start gap-3 lg:grid-cols-2 xl:hidden">
        @forelse ($reviews as $rev)
            <article wire:key="mod-rev-{{ $rev->id }}" class="shop-card space-y-2.5 {{ $rev->moderation_status === 'flagged' ? '!border-warning' : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold">{{ $rev->reviewer_name }}</p>
                        <p class="text-sm leading-tight text-warning" aria-label="{{ $rev->rating }} dari 5 bintang">{{ str_repeat('★', $rev->rating) }}<span class="text-base-300">{{ str_repeat('★', 5 - $rev->rating) }}</span></p>
                    </div>
                    <span class="shop-pill {{ $rev->moderation_status === 'approved' ? 'bg-accent/12 text-primary' : ($rev->moderation_status === 'flagged' ? 'bg-warning/25 text-warning-content' : 'bg-error/10 text-error') }}">
                        {{ $rev->moderation_status === 'approved' ? 'Tayang' : ($rev->moderation_status === 'flagged' ? 'Ditahan sistem' : 'Disembunyikan') }}
                    </span>
                </div>

                <p class="text-xs text-base-content/60">
                    {{ $rev->product?->name ?? 'Produk dihapus' }}@if ($rev->order), {{ $rev->order->order_code }}@endif<br>
                    {{ $rev->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                </p>

                @if ($rev->comment)
                    <p class="text-[13px] leading-relaxed">{{ $rev->comment }}</p>
                @endif

                @if ($rev->image_path)
                    <button type="button" data-zoom data-zoom-title="Foto dari {{ $rev->reviewer_name }}" aria-label="Perbesar foto ulasan" class="cursor-zoom-in">
                        <img src="/storage/{{ ltrim($rev->image_path, '/') }}" alt="Foto ulasan" loading="lazy" class="size-24 rounded-xl object-cover">
                    </button>
                @endif

                @if ($rev->moderation_note)
                    <p class="rounded-xl bg-warning/15 px-3 py-2 text-xs text-warning-content">Catatan moderasi: {{ $rev->moderation_note }}</p>
                @endif

                <x-admin.review-actions :review="$rev" class="pt-1" />
            </article>
        @empty
            <x-admin.empty icon="star" title="Belum ada ulasan di sini" />
        @endforelse
    </div>

    {{-- Desktop: tabel moderasi --}}
    <div class="hidden xl:block">
        @if ($reviews->isEmpty())
            <x-admin.empty icon="star" title="Belum ada ulasan di sini" />
        @else
            <div class="admin-panel">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Pembeli</th>
                            <th>Produk</th>
                            <th>Ulasan</th>
                            <th>Status</th>
                            <th class="!text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reviews as $rev)
                            <tr wire:key="row-rev-{{ $rev->id }}">
                                <td>
                                    <p class="font-bold">{{ $rev->reviewer_name }}</p>
                                    <p class="whitespace-nowrap text-warning" aria-label="{{ $rev->rating }} dari 5 bintang">{{ str_repeat('★', $rev->rating) }}<span class="text-base-300">{{ str_repeat('★', 5 - $rev->rating) }}</span></p>
                                    <p class="whitespace-nowrap text-xs text-base-content/55">{{ $rev->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}</p>
                                </td>
                                <td>
                                    <p class="font-semibold">{{ $rev->product?->name ?? 'Produk dihapus' }}</p>
                                    <p class="text-xs text-base-content/55">{{ $rev->order?->order_code }}</p>
                                </td>
                                <td class="min-w-56">
                                    <p class="[overflow-wrap:anywhere]">{{ $rev->comment }}</p>
                                    @if ($rev->image_path)
                                        <button type="button" data-zoom data-zoom-title="Foto dari {{ $rev->reviewer_name }}" aria-label="Perbesar foto ulasan" class="mt-1.5 cursor-pointer">
                                            <img src="/storage/{{ ltrim($rev->image_path, '/') }}" alt="Foto ulasan" loading="lazy" class="size-14 rounded-lg object-cover">
                                        </button>
                                    @endif
                                    @if ($rev->moderation_note)
                                        <p class="mt-1 text-xs text-base-content/55">Catatan: {{ $rev->moderation_note }}</p>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">
                                    <span class="shop-pill {{ $rev->moderation_status === 'approved' ? 'bg-accent/12 text-primary' : ($rev->moderation_status === 'flagged' ? 'bg-warning/25 text-warning-content' : 'bg-error/10 text-error') }}">
                                        {{ $rev->moderation_status === 'approved' ? 'Tayang' : ($rev->moderation_status === 'flagged' ? 'Ditahan sistem' : 'Disembunyikan') }}
                                    </span>
                                </td>
                                <td>
                                    <x-admin.review-actions :review="$rev" table />
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{ $reviews->links('components.admin.pagination') }}

    @if ($showConfirmModal)
        <x-admin.modal :title="$confirmTitle" close="$set('showConfirmModal', false)">
            <p class="text-[13px] leading-relaxed text-base-content/75">{{ $confirmMessage }}</p>
            <x-slot:footer>
                <button type="button" wire:click="$set('showConfirmModal', false)" class="shop-btn shop-btn-quiet flex-1">Batal</button>
                <button type="button" wire:click="executeAction" wire:loading.attr="disabled" class="shop-btn flex-1 {{ $targetAction === 'delete' ? 'bg-error text-error-content' : 'shop-btn-primary' }}">
                    {{ $targetAction === 'delete' ? 'Ya, hapus' : ($targetAction === 'hide' ? 'Ya, sembunyikan' : 'Ya, tayangkan') }}
                </button>
            </x-slot:footer>
        </x-admin.modal>
    @endif
</div>