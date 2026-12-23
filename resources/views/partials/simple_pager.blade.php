@php
    /** @var \Illuminate\Contracts\Pagination\LengthAwarePaginator $paginator */
    $currentPage = max(1, (int) $paginator->currentPage());
    $lastPage = max(1, (int) $paginator->lastPage());

    // The first and last pages, the pages either side of this one, and a few more at either end, so the
    // list stays about the same length as you move along it. A gap of one page shows that page.
    $shown = [1, $lastPage, $currentPage - 1, $currentPage, $currentPage + 1];
    if ($currentPage <= 3) {
        $shown = array_merge($shown, [2, 3, 4]);
    }
    if ($currentPage >= $lastPage - 2) {
        $shown = array_merge($shown, [$lastPage - 1, $lastPage - 2, $lastPage - 3]);
    }
    $shown = array_values(array_unique(array_filter($shown, fn ($page) => $page >= 1 && $page <= $lastPage)));
    sort($shown);
    $filled = [];
    foreach ($shown as $index => $page) {
        if ($index > 0 && $page - $shown[$index - 1] === 2) {
            $filled[] = $page - 1;
        }
        $filled[] = $page;
    }
    $shown = $filled;

    $linkClass = 'inline-flex min-w-8 items-center justify-center px-1.5 py-1 text-base font-medium text-[#0b5cad] hover:underline';
    $mutedClass = 'inline-flex min-w-8 items-center justify-center px-1.5 py-1 text-base text-[#9aa3ad]';
    $arrow = fn (string $d) => '<svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="'.$d.'"/></svg>';
    $double = fn (bool $forward) => $arrow($forward ? 'M4 4l6 6-6 6M10 4l6 6-6 6' : 'M16 4l-6 6 6 6M10 4L4 10l6 6');
    $single = fn (bool $forward) => $arrow($forward ? 'M7 4l6 6-6 6' : 'M13 4l-6 6 6 6');
@endphp

@if($paginator->hasPages())
    {{-- Plain page links with no box (planning #90). --}}
    <nav class="site-pager {{ ($position ?? 'bottom') === 'top' ? 'mb-2' : 'mt-2' }} flex flex-wrap items-center justify-center gap-x-1 text-[#0f2133]" aria-label="{{ $label }}">
        @if($paginator->onFirstPage())
            <span class="{{ $mutedClass }}" aria-disabled="true" aria-label="First page">{!! $double(false) !!}</span>
            <span class="{{ $mutedClass }}" aria-disabled="true" aria-label="Previous page">{!! $single(false) !!}</span>
        @else
            <a class="{{ $linkClass }}" href="{{ $paginator->url(1) }}" aria-label="First page">{!! $double(false) !!}</a>
            <a class="{{ $linkClass }}" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page">{!! $single(false) !!}</a>
        @endif

        @foreach($shown as $index => $page)
            @if($index > 0 && $page - $shown[$index - 1] > 1)
                <span class="{{ $mutedClass }}" aria-hidden="true">&hellip;</span>
            @endif
            @if($page === $currentPage)
                <span class="inline-flex min-w-8 items-center justify-center px-1.5 py-1 text-base font-bold underline decoration-2 underline-offset-4" aria-current="page">{{ $page }}</span>
            @else
                <a class="{{ $linkClass }}" href="{{ $paginator->url($page) }}">{{ $page }}</a>
            @endif
        @endforeach

        @if($paginator->hasMorePages())
            <a class="{{ $linkClass }}" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page">{!! $single(true) !!}</a>
            <a class="{{ $linkClass }}" href="{{ $paginator->url($lastPage) }}" aria-label="Last page">{!! $double(true) !!}</a>
        @else
            <span class="{{ $mutedClass }}" aria-disabled="true" aria-label="Next page">{!! $single(true) !!}</span>
            <span class="{{ $mutedClass }}" aria-disabled="true" aria-label="Last page">{!! $double(true) !!}</span>
        @endif
    </nav>
@endif
