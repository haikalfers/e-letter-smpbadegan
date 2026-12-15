<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title', 'E-Surat') · SMPN 1 Badegan</title>
    @vite(['resources/css/app.css','resources/js/app.js'])
    @livewireStyles
</head>
<body>
@if(!auth()->check() || auth()->user()->must_change_password)
    <x-guest>@yield('content')</x-guest>
@else
    <a class="sr-only focus:not-sr-only" href="#content">Lewati navigasi</a>
    <aside class="hidden lg:block"><x-brand /><x-sidebar /></aside>
    <dialog id="drawer" aria-label="Menu layanan">
        <div class="actions justify-between"><x-brand />
            <button class="quiet" autofocus aria-label="Tutup menu" onclick="drawer.close()"><x-icon name="x" /></button>
        </div>
        <x-sidebar />
    </dialog>
    <div class="lg:pl-64">
        <x-topbar />
        <main id="content">
            <x-feedback />
            @yield('content')
        </main>
    </div>
    <x-confirmation />
    @if(session()->has('credentials') && auth()->user()->role->value === 'admin')
        <x-credentials />
    @endif
@endif
@livewireScripts
</body>
</html>
