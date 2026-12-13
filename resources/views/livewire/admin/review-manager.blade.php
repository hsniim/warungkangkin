<div class="space-y-4 pb-6">
    <div class="bg-base-100 p-4 rounded-2xl shadow-xs border border-base-200">
        <h1 class="font-bold text-lg">Moderasi Ulasan & Foto Pembeli</h1>
        <p class="text-xs text-base-content/60">Tinjau ulasan yang ditahan otomatis sistem atau sembunyikan ulasan yang tidak sesuai</p>
    </div>

    <div class="flex flex-col sm:flex-row gap-2">
        <div class="join bg-base-100 p-1 rounded-xl border border-base-200">
            <button type="button" wire:click="$set('statusFilter', 'all')" class="btn btn-xs join-item rounded-lg {{ $statusFilter === 'all' ? 'btn-primary' : 'btn-ghost' }}">
                Semua
            </button>
            <button type="button" wire:click="$set('statusFilter', 'flagged')" class="btn btn-xs join-item rounded-lg {{ $statusFilter === 'flagged' ? 'btn-warning font-bold' : 'btn-ghost' }}">
                Perlu Dicek ({{ $flaggedCount }})
            </button>
            <button type="button" wire:click="$set('statusFilter', 'approved')" class="btn btn-xs join-item rounded-lg {{ $statusFilter === 'approved' ? 'btn-primary' : 'btn-ghost' }}">
                Tayang
            </button>
            <button type="button" wire:click="$set('statusFilter', 'hidden')" class="btn btn-xs join-item rounded-lg {{ $statusFilter === 'hidden' ? 'btn-primary' : 'btn-ghost' }}">
                Disembunyikan
            </button>
        </div>

        <input
            type="search"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari nama pembeli, produk, atau isi ulasan..."
            class="input input-bordered input-sm flex-1 bg-base-100 rounded-xl"
        />
    </div>

    <div class="space-y-2.5">
        @forelse ($reviews as $rev)
            <div wire:key="mod-rev-{{ $rev->id }}" class="bg-base-100 p-4 rounded-2xl border {{ $rev->moderation_status === 'flagged' ? 'border-warning' : 'border-base-200' }} shadow-2xs space-y-2">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="font-bold text-sm">{{ $rev->reviewer_name }}</span>
                            <span class="text-xs text-warning">{{ str_repeat('★', $rev->rating) }}</span>
                            @if ($rev->moderation_status === 'approved')
                                <span class="badge badge-xs badge-success font-bold">TAYANG</span>
                            @elseif ($rev->moderation_status === 'flagged')
                                <span class="badge badge-xs badge-warning font-bold">DITAHAN SISTEM</span>
                            @else
                                <span class="badge badge-xs badge-error font-bold">DISEMBUNYIKAN</span>
                            @endif
                        </div>
                        <p class="text-xs text-base-content/70 mt-0.5">
                            Produk: <strong>{{ $rev->product?->name ?? 'Produk Dihapus' }}</strong>
                            @if ($rev->order)
                                · Nota: <span class="font-mono">{{ $rev->order->order_code }}</span>
                            @endif
                        </p>
                    </div>

                    <span class="text-[11px] text-base-content/50">{{ $rev->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</span>
                </div>

                @if ($rev->moderation_note)
                    <p class="text-[11px] bg-warning/15 text-warning-content px-2.5 py-1 rounded-lg">
                        Catatan Moderasi: {{ $rev->moderation_note }}
                    </p>
                @endif

                @if ($rev->comment)
                    <p class="text-xs text-base-content/85 bg-base-200/50 p-2.5 rounded-xl">{{ $rev->comment }}</p>
                @endif

                @if ($rev->image_path)
                    <div>
                        <img
                            src="/storage/{{ ltrim($rev->image_path, '/') }}"
                            alt="Foto Ulasan"
                            wire:click="$set('lightboxUrl', '/storage/{{ ltrim($rev->image_path, '/') }}')"
                            class="w-24 h-24 object-cover rounded-xl border border-base-300 cursor-pointer"
                        >
                    </div>
                @endif

                <div class="flex flex-wrap items-center gap-2 pt-1">
                    @if ($rev->moderation_status !== 'approved')
                        <button type="button" wire:click="askAction({{ $rev->id }}, 'approve')" class="btn btn-xs btn-success text-success-content rounded-lg font-bold">
                            ✓ Tayangkan Ulasan
                        </button>
                    @endif

                    @if ($rev->moderation_status !== 'hidden')
                        <button type="button" wire:click="askAction({{ $rev->id }}, 'hide')" class="btn btn-xs btn-outline btn-warning rounded-lg font-semibold">
                            🙈 Sembunyikan
                        </button>
                    @endif

                    <button type="button" wire:click="askAction({{ $rev->id }}, 'delete')" class="btn btn-xs btn-ghost text-error ml-auto rounded-lg">
                        Hapus Permanen
                    </button>
                </div>
            </div>
        @empty
            <div class="bg-base-100 rounded-2xl p-10 text-center shadow-xs space-y-2">
                <p class="text-3xl">⭐</p>
                <p class="font-bold text-sm">Belum ada ulasan pada filter ini</p>
            </div>
        @endforelse
    </div>

    <div>
        {{ $reviews->links() }}
    </div>

    {{-- Modal Konfirmasi Aksi Moderasi --}}
    @if ($showConfirmModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/65 p-4">
            <div class="bg-base-100 w-full max-w-sm rounded-2xl shadow-2xl p-5 space-y-3.5 text-center">
                <p class="text-3xl">🛡️</p>
                <h3 class="font-extrabold text-base">{{ $confirmTitle }}</h3>
                <p class="text-xs text-base-content/75">{{ $confirmMessage }}</p>

                <div class="grid grid-cols-2 gap-2 pt-1">
                    <button type="button" wire:click="$set('showConfirmModal', false)" class="btn btn-ghost btn-sm rounded-xl">Batal</button>
                    <button type="button" wire:click="executeAction" class="btn btn-primary btn-sm rounded-xl font-bold">Ya, Lanjutkan</button>
                </div>
            </div>
        </div>
    @endif

    {{-- Lightbox Foto Ulasan --}}
    @if ($lightboxUrl)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4" wire:click="$set('lightboxUrl', null)">
            <img src="{{ $lightboxUrl }}" alt="Foto Ulasan" class="max-w-lg w-full max-h-[80vh] object-contain rounded-2xl">
        </div>
    @endif
</div>