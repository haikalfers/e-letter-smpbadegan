@extends('layout')
@section('content')<x-heading title="Riwayat pengajuan"><a class="button" href="{{ route('requests.create') }}"><x-icon name="plus" />Ajukan surat</a></x-heading><livewire:request-table />@endsection
