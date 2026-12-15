@extends('layout')
@section('content')
<h1>{{ $user->exists?'Kelola':'Tambah' }} akun {{ $role }}</h1>
<form class="panel" method="post" action="{{ $user->exists ? route('users.update',$user) : route('users.store') }}">@csrf @if($user->exists) @method('PUT') @endif
<h2>Informasi akun</h2>
@if(!$user->exists && $role!=='admin')
    <p class="text-slate-600">Kosongkan nama pengguna untuk memakai {{ $role==='siswa'?'NIS':'NIP' }} secara otomatis. Isi jika ingin memakai nama pengguna khusus.
        @if($role==='guru') Guru tanpa NIP harus menggunakan nama pengguna khusus. @endif
    </p>
@endif
<input type="hidden" name="role" value="{{ $role }}">
<div class="fields">
    <x-field name="name" label="Nama lengkap *" :value="$user->name" />
    <x-field name="username" label="Nama pengguna" :value="$user->username" />
    <x-field name="email" label="Surel" :value="$user->email" type="email" />
</div>
@if($role!=='admin')
    <h2 class="pt-4 border-t">Data {{ $role }}</h2>
    <div class="fields">
        @foreach(config('profiles.'.$role) as $key=>$label)
            <x-field :name="$key" :label="$label.($key==='nis'?' *':'')" :type="$key==='birth_date'?'date':'text'" :value="$profile?->$key" />
        @endforeach
    </div>
@endif
<button>{{ $role==='admin'?'Lanjut ke konfirmasi':'Simpan akun' }}</button></form>
@if($user->exists)
<section class="panel"><h2>Akses akun</h2><div class="actions"><form data-confirm="Ubah status akses akun ini?" method="post" action="{{ route('users.toggle',$user) }}">@csrf<button>{{ $user->is_active?'Nonaktifkan':'Aktifkan' }} akun</button></form>
<form method="post" action="{{ route('users.reset',$user) }}" data-confirm="Atur ulang kata sandi akun ini?">@csrf<button class="secondary">Atur ulang kata sandi</button></form>
<form method="post" action="{{ route('users.destroy',$user) }}" data-confirm="Hapus akun ini?">@csrf @method('DELETE')<button class="danger">Hapus akun</button></form></div></section>@endif
@endsection
