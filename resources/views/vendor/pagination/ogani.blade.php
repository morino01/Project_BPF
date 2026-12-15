@if ($paginator->hasPages())
    <div class="product__pagination">
        @unless ($paginator->onFirstPage())
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev"><i class="fa fa-long-arrow-left"></i></a>
        @endunless

        @foreach ($elements as $element)
            @if (is_string($element))
                <a href="#" onclick="return false">{{ $element }}</a>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    <a href="{{ $url }}" @class(['active' => $page == $paginator->currentPage()])>{{ $page }}</a>
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next"><i class="fa fa-long-arrow-right"></i></a>
        @endif
    </div>
@endif
