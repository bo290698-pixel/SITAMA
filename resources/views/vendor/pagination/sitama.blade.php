@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" style="display:flex;align-items:center;gap:5px;flex-wrap:wrap;">
        {{-- Previous Page Link --}}
        @if ($paginator->onFirstPage())
            <span style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:8px;border:1px solid #e2ebe9;background:#f4f8f7;color:#a0b2b0;font-size:0.78rem;cursor:not-allowed;">
                &lsaquo;
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
               style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:8px;border:1px solid #dbe6e4;background:#ffffff;color:#143836;font-size:0.78rem;font-weight:600;text-decoration:none;transition:all .15s;">
                &lsaquo;
            </a>
        @endif

        {{-- Pagination Elements --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <span style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 6px;color:#6c8280;font-size:0.78rem;">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page"
                              style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:8px;background:linear-gradient(180deg,#008B5E 0%,#096781 100%);color:#ffffff;font-size:0.78rem;font-weight:700;box-shadow:0 3px 10px rgba(9,103,129,0.22);">
                            {{ $page }}
                        </span>
                    @else
                        <a href="{{ $url }}"
                           style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:8px;border:1px solid #dbe6e4;background:#ffffff;color:#143836;font-size:0.78rem;font-weight:500;text-decoration:none;transition:all .15s;">
                            {{ $page }}
                        </a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Next Page Link --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next"
               style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:8px;border:1px solid #dbe6e4;background:#ffffff;color:#143836;font-size:0.78rem;font-weight:600;text-decoration:none;transition:all .15s;">
                &rsaquo;
            </a>
        @else
            <span style="display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 10px;border-radius:8px;border:1px solid #e2ebe9;background:#f4f8f7;color:#a0b2b0;font-size:0.78rem;cursor:not-allowed;">
                &rsaquo;
            </span>
        @endif
    </nav>
@endif
