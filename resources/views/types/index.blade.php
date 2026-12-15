@extends('layout')
@section('content')<h1>Jenis surat</h1><a class="button" href="{{ route('types.create') }}">Tambah jenis surat</a>
<div class="panel divide-y">@forelse($types as $type)<article class="py-4"><a href="{{ route('types.edit',$type) }}">{{ $type->name }}</a> · {{ ucfirst($type->target_role) }} · {{ $type->is_active?'Aktif':'Nonaktif' }}</article>@empty<p>Belum ada jenis surat.</p>@endforelse</div>{{ $types->onEachSide(1)->links('components.pagination',['reactive'=>false]) }}@endsection
