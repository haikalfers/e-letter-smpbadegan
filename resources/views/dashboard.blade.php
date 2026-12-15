@extends('layout')
@section('content')
@php($admin = auth()->user()->role->value === 'admin')
<x-heading :title="$admin ? 'Dashboard Tata Usaha' : 'Beranda'">
    @if($admin)
        <a class="button" href="{{ route('requests.index',['status'=>'diajukan']) }}"><x-icon name="inbox" />Tinjau pengajuan</a>
    @else
        <a class="button" href="{{ route('requests.create') }}"><x-icon name="plus" />Ajukan surat</a>
    @endif
</x-heading>
<p>Selamat datang, {{ auth()->user()->name }}.</p>
@if(!$admin && !empty($counts['perlu_revisi']))
    <p class="warning">Ada pengajuan yang perlu Anda perbaiki. <a href="{{ route('requests.index',['status'=>'perlu_revisi']) }}">Lihat revisi</a></p>
@endif
<section>
    <h2>Ringkasan pengajuan</h2>
    <div class="grid grid-cols-2 gap-3 xl:grid-cols-3">
        @foreach(['diajukan'=>'inbox','perlu_revisi'=>'pen-line','diproses'=>'clock','selesai'=>'circle-check','ditolak'=>'circle-x','dibatalkan'=>'ban'] as $value=>$icon)
            <x-stat :status="App\Enums\RequestStatus::from($value)" :count="$counts[$value] ?? 0" :icon="$icon" />
        @endforeach
    </div>
</section>
<section class="panel">
    <h2>Akses cepat</h2>
    <div class="actions">
        @foreach(($admin ? ['archive'=>'Arsip surat terbit','incoming.create'=>'Catat surat masuk','users.index'=>'Kelola pengguna'] : ['requests.index'=>'Riwayat pengajuan']) as $route=>$label)
            <a class="button secondary" href="{{ route($route) }}">{{ $label }}<x-icon name="arrow-right" /></a>
        @endforeach
        @unless($admin)
            <a class="button secondary" href="{{ route('requests.index',['status'=>'selesai']) }}">Surat terbit<x-icon name="arrow-right" /></a>
        @endunless
    </div>
</section>
@endsection
