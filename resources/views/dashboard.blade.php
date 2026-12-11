@extends('layout')
@section('content')
<h1>{{ auth()->user()->role->value === 'admin' ? 'Dashboard Tata Usaha' : 'Beranda' }}</h1>
<p>Selamat datang, {{ auth()->user()->name }}.</p><h2>Ringkasan pengajuan</h2>
<div class="grid grid-cols-2 gap-3 lg:grid-cols-3">@foreach(App\Enums\RequestStatus::cases() as $status)<article class="rounded border bg-white p-4"><p>{{ ucfirst(str_replace('_',' ',$status->value)) }}</p><strong class="text-3xl">{{ $counts[$status->value] ?? 0 }}</strong></article>@endforeach</div>
@endsection
