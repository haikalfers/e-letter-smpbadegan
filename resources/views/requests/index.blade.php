@extends('layout')
@section('content')<h1>Riwayat pengajuan</h1><a class="button" href="{{ route('requests.create') }}">Ajukan surat</a><livewire:request-table />@endsection
