{{-- Page links of an account list (accounts Platinum S7): what is shown, then Back, the page numbers (tablet and PC) and Next.
     Used as $items->links('components.pager'); $paginator and $elements come from Laravel. Look: .ac-pager in resources/css/account-pages.css. --}}
@if ($paginator->hasPages())
    <nav aria-label="{{ __('terms.pager.label') }}" class="ac-pager" data-pager>
        <p class="ov-note">{{ __('terms.pager.shown', ['first' => $paginator->firstItem(), 'last' => $paginator->lastItem(), 'total' => $paginator->total()]) }}</p>

        <div class="ac-pager-links">
            @if ($paginator->onFirstPage())
                <span class="ov-btn" aria-disabled="true">{{ __('terms.pager.back') }}</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="ov-btn">{{ __('terms.pager.back') }}</a>
            @endif

            <ul class="ac-pager-pages">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li aria-hidden="true">{{ $element }}</li>
                    @else
                        @foreach ($element as $page => $url)
                            <li>
                                <a href="{{ $url }}" aria-label="{{ __('terms.pager.page', ['page' => $page]) }}" @if ($page === $paginator->currentPage()) aria-current="page" @endif @class(['ov-btn', 'ov-btn-main' => $page === $paginator->currentPage()])>{{ $page }}</a>
                            </li>
                        @endforeach
                    @endif
                @endforeach
            </ul>

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="ov-btn">{{ __('terms.pager.next') }}</a>
            @else
                <span class="ov-btn" aria-disabled="true">{{ __('terms.pager.next') }}</span>
            @endif
        </div>
    </nav>
@endif
