<div class="guest"><main class="panel"><x-brand /><x-feedback />{{ $slot }}
    @auth <x-logout /> @endauth
</main></div>
