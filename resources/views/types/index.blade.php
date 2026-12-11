@extends('layout')
@section('content')<h1>Jenis surat</h1><a class="button" href="{{ route('types.create') }}">Tambah jenis surat</a>
@forelse($types as $type)<article><a href="{{ route('types.edit',$type) }}">{{ $type->name }}</a> · {{ ucfirst($type->target_role) }} · {{ $type->is_active?'Aktif':'Nonaktif' }}</article>@empty<p>Belum ada jenis surat.</p>@endforelse{{ $types->links() }}@endsection
