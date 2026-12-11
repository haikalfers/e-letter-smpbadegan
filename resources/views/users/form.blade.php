@extends('layout')
@section('content')
<h1>{{ $user->exists?'Kelola':'Tambah' }} akun {{ $role }}</h1>
<form method="post" action="{{ $user->exists ? route('users.update',$user) : route('users.store') }}">@csrf @if($user->exists) @method('PUT') @endif
@if(!$user->exists && $role!=='admin')<p>Kosongkan nama pengguna untuk memakai {{ $role==='siswa'?'NIS':'NIP' }}.</p>@endif
<input type="hidden" name="role" value="{{ $role }}">
@foreach(['name'=>'Nama lengkap','username'=>'Nama pengguna','email'=>'Surel'] as $key=>$label)
<label>{{ $label }}<input name="{{ $key }}" value="{{ old($key,$user->$key) }}"></label>@endforeach
@foreach(config('profiles.'.$role, []) as $key=>$label)<label>{{ $label }}<input name="{{ $key }}" type="{{ $key==='birth_date'?'date':'text' }}" value="{{ old($key,$profile?->$key) }}"></label>@endforeach
<button>{{ $role==='admin'?'Lanjut ke konfirmasi':'Simpan akun' }}</button></form>
@if($user->exists)
<form method="post" action="{{ route('users.toggle',$user) }}">@csrf<button>{{ $user->is_active?'Nonaktifkan':'Aktifkan' }} akun</button></form>
<form method="post" action="{{ route('users.reset',$user) }}" onsubmit="return confirm('Atur ulang kata sandi akun ini?')">@csrf<button>Atur ulang kata sandi</button></form>
<form method="post" action="{{ route('users.destroy',$user) }}" onsubmit="return confirm('Hapus akun ini?')">@csrf @method('DELETE')<button>Hapus akun</button></form>@endif
@endsection
