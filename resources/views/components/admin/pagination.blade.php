@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-3 py-2" aria-label="Halaman">
        <button type="button" wire:click="previousPage('{{ $paginator->getPageName() }}')" x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })" @disabled($paginator->onFirstPage()) class="shop-btn shop-btn-quiet shop-btn-sm">
            Sebelumnya
        </button>
        <span class="text-xs font-semibold text-base-content/55">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>
        <button type="button" wire:click="nextPage('{{ $paginator->getPageName() }}')" x-on:click="window.scrollTo({ top: 0, behavior: 'smooth' })" @disabled(! $paginator->hasMorePages()) class="shop-btn shop-btn-quiet shop-btn-sm">
            Berikutnya
        </button>
    </nav>
@endif