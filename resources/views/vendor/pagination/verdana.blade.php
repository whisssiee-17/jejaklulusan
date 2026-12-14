@if ($paginator->hasPages())
<nav class="v-pagination" role="navigation" aria-label="Navigasi halaman">
    @if ($paginator->onFirstPage())
        <span class="v-btn v-btn-ghost v-btn-sm v-disabled">Sebelumnya</span>
    @else
        <a href="{{ $paginator->previousPageUrl() }}" class="v-btn v-btn-secondary v-btn-sm">Sebelumnya</a>
    @endif

    <span class="v-caption font-mono">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

    @if ($paginator->hasMorePages())
        <a href="{{ $paginator->nextPageUrl() }}" class="v-btn v-btn-secondary v-btn-sm">Berikutnya</a>
    @else
        <span class="v-btn v-btn-ghost v-btn-sm v-disabled">Berikutnya</span>
    @endif
</nav>
@endif
