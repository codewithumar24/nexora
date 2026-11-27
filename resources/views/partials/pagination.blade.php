@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="{{ __('common.pagination') }}">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true" class="faint">&lsaquo;</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="{{ __('common.previous') }}">&lsaquo;</a>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="faint">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="is-current" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="{{ __('common.next') }}">&rsaquo;</a>
        @else
            <span aria-disabled="true" class="faint">&rsaquo;</span>
        @endif
    </nav>
@endif
