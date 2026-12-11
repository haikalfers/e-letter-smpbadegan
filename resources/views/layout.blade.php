<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title', 'E-Surat') · SMPN 1 Badegan</title>@vite('resources/css/app.css')@livewireStyles</head>
<body><header><strong>SMPN 1 Badegan</strong><span>Layanan E-Surat</span></header><div class="shell">
@auth
<details class="drawer" open><summary>Menu layanan</summary><nav>
@foreach(config('navigation.'.(auth()->user()->role->value === 'admin' ? 'admin' : 'requester')) as $label => $route)
@if(Route::has($route))<a href="{{ route($route) }}" @if(request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>@else<span>{{ $label }}</span>@endif
@endforeach
<a href="{{ route('profile.edit') }}">Profil saya</a><a href="{{ route('password.edit') }}">Ubah kata sandi</a>
<form method="post" action="{{ route('logout') }}">@csrf<button>Keluar</button></form>
</nav></details>
@endauth
<main>@if(session('status'))<p role="status">{{ session('status') }}</p>@endif
@if($errors->any())<ul role="alert">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>@endif
@yield('content')</main></div>@livewireScripts
<script>const menu=document.querySelector('.drawer');if(menu && matchMedia('(max-width: 720px)').matches)menu.open=false;</script></body></html>
