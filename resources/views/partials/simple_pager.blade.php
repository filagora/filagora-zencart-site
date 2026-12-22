@php
    /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator */
    $currentPage = max(1, (int) $paginator->currentPage());
    $lastPage = max(1, (int) $paginator->lastPage());
    $window = 2;
    $start = max(1, $currentPage - $window);
    $end = min($lastPage, $currentPage + $window);

    if ($start <= 3) {
        $start = 1;
    }
    if ($end >= $lastPage - 2) {
        $end = $lastPage;
    }

    $linkClass = 'px-1.5 py-0.5 font-medium text-[#0b5cad] hover:underline';
    $mutedClass = 'px-1.5 py-0.5 text-[#9aa3ad]';
@endphp

@if($paginator->hasPages())
    {{-- Plain text page links with no box (planning #90). --}}
    <nav class="site-pager {{ ($position ?? 'bottom') === 'top' ? 'mb-2' : 'mt-2' }} flex flex-wrap items-center justify-center gap-x-1 text-sm text-[#0f2133]" aria-label="{{ $label }}">
        @if($paginator->onFirstPage())
            <span class="{{ $mutedClass }}" aria-disabled="true" aria-label="First page">&laquo;</span>
            <span class="{{ $mutedClass }}" aria-disabled="true" aria-label="Previous page">&lsaquo;</span>
        @else
            <a class="{{ $linkClass }}" href="{{ $paginator->url(1) }}" aria-label="First page">&laquo;</a>
            <a class="{{ $linkClass }}" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">&lsaquo;</a>
        @endif

        @if($start > 1)
            <a class="{{ $linkClass }}" href="{{ $paginator->url(1) }}">1</a>
        @endif
        @if($start > 2)
            <span class="{{ $mutedClass }}" aria-hidden="true">&hellip;</span>
        @endif
        @for($page = $start; $page <= $end; $page++)
            @if($page === $currentPage)
                <span class="px-1.5 py-0.5 font-bold" aria-current="page">{{ $page }}</span>
            @else
                <a class="{{ $linkClass }}" href="{{ $paginator->url($page) }}">{{ $page }}</a>
            @endif
        @endfor
        @if($end < $lastPage - 1)
            <span class="{{ $mutedClass }}" aria-hidden="true">&hellip;</span>
        @endif
        @if($end < $lastPage)
            <a class="{{ $linkClass }}" href="{{ $paginator->url($lastPage) }}">{{ $lastPage }}</a>
        @endif

        @if($paginator->hasMorePages())
            <a class="{{ $linkClass }}" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">&rsaquo;</a>
            <a class="{{ $linkClass }}" href="{{ $paginator->url($lastPage) }}" aria-label="Last page">&raquo;</a>
        @else
            <span class="{{ $mutedClass }}" aria-disabled="true" aria-label="Next page">&rsaquo;</span>
            <span class="{{ $mutedClass }}" aria-disabled="true" aria-label="Last page">&raquo;</span>
        @endif
    </nav>
@endif
