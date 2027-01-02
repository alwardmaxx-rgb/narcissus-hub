@if($paginator->hasPages())
<nav class="pager" aria-label="الصفحات">
  <span>{{ number_format($paginator->firstItem()) }} إلى {{ number_format($paginator->lastItem()) }} من {{ number_format($paginator->total()) }}</span>
  <div class="links">
    @if($paginator->onFirstPage())<span class="no">@icon('prev')</span>@else<a href="{{ $paginator->previousPageUrl() }}" aria-label="السابق">@icon('prev')</a>@endif
    @foreach($elements as $element)
      @if(is_string($element))<span class="gap">…</span>@else
        @foreach($element as $page => $url)@if($page == $paginator->currentPage())<span class="on" aria-current="page">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif @endforeach
      @endif
    @endforeach
    @if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" aria-label="التالي">@icon('next')</a>@else<span class="no">@icon('next')</span>@endif
  </div>
</nav>
@endif
