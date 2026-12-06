@if ($p->hasPages())
<nav class="pager" aria-label="Halaman">
    @if ($p->onFirstPage())
        <span class="disabled"><x-icon name="chevron-left" class="ico ico-sm" /></span>
    @else
        <a href="{{ $p->previousPageUrl() }}" aria-label="Sebelumnya"><x-icon name="chevron-left" class="ico ico-sm" /></a>
    @endif
    <span class="current">{{ $p->currentPage() }} / {{ $p->lastPage() }}</span>
    @if ($p->hasMorePages())
        <a href="{{ $p->nextPageUrl() }}" aria-label="Berikutnya"><x-icon name="chevron-right" class="ico ico-sm" /></a>
    @else
        <span class="disabled"><x-icon name="chevron-right" class="ico ico-sm" /></span>
    @endif
</nav>
@endif
