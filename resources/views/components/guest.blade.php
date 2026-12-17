<div class="guest"><main class="panel">
    <div class="identity guest-brand"><x-brand /><x-envelope-art /></div>
    <div class="space-y-5 p-5 sm:p-8">
        <x-feedback />{{ $slot }}
        @auth <x-logout /> @endauth
    </div>
</main></div>
