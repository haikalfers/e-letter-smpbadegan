<nav aria-label="Menu layanan">
    @foreach(config('navigation.'.(auth()->user()->role->value === 'admin' ? 'admin' : 'requester')) as $group => $links)
        <p class="eyebrow">{{ $group }}</p>
        @foreach($links as $route => [$label, $icon])
            <a href="{{ route($route) }}" @if(request()->routeIs($route) || (str_ends_with($route,'.index') && request()->routeIs(str_replace('.index','.*',$route)) && !request()->routeIs('requests.create'))) aria-current="page" @endif>
                <x-icon :name="$icon" /> {{ $label }}
            </a>
        @endforeach
    @endforeach
</nav>
