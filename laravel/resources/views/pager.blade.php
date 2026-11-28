@if($page->hasPages())
<nav class="pager" aria-label="Halaman">@if($page->previousPageUrl())<a href="{{ $page->previousPageUrl() }}">← Sebelumnya</a>@endif
<span>{{ $page->currentPage() }} / {{ $page->lastPage() }}</span>
@if($page->nextPageUrl())<a href="{{ $page->nextPageUrl() }}">Berikutnya →</a>@endif</nav>
@endif
