@if($paginator->hasPages())
    <nav aria-label="Halaman hasil" class="actions justify-between">
        <small>{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }} hasil</small>
        <div class="actions">
            @foreach($elements as $element)
                @if(is_string($element))
                    <span>…</span>
                @else
                    @foreach($element as $page=>$url)
                        @if($page === $paginator->currentPage())
                            <span aria-current="page" class="button min-w-11">{{ $page }}</span>
                        @elseif($reactive)
                            <button type="button" class="secondary min-w-11" aria-label="Halaman {{ $page }}" wire:key="page-{{ $page }}" wire:click="gotoPage({{ $page }})">{{ $page }}</button>
                        @else
                            <a class="button secondary min-w-11" aria-label="Halaman {{ $page }}" href="{{ $url }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </div>
    </nav>
@endif
