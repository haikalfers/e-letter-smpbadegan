@extends('layout')
@section('content')
@php($admin = auth()->user()->role->value === 'admin')
<x-welcome :admin="$admin" />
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
<section>
    <h2>Akses cepat</h2>
    <nav class="quick-links" aria-label="Akses cepat">
        @foreach(($admin ? ['archive'=>'Arsip surat terbit','incoming.create'=>'Catat surat masuk','users.index'=>'Kelola pengguna'] : ['requests.index'=>'Riwayat pengajuan']) as $route=>$label)
            <a href="{{ route($route) }}"><x-icon :name="['archive'=>'archive','incoming.create'=>'mail-open','users.index'=>'users','requests.index'=>'history'][$route]" />{{ $label }}<x-icon name="chevron-down" /></a>
        @endforeach
        @unless($admin)
            <a href="{{ route('requests.index',['status'=>'selesai']) }}"><x-icon name="files" />Surat terbit<x-icon name="chevron-down" /></a>
        @endunless
    </nav>
</section>
@endsection
