@extends('layout')
@section('content')
<h1>Profil saya</h1>
<form class="panel max-w-xl" method="post" action="{{ route('profile.update') }}">@csrf @method('PATCH')
<h2>Informasi akun</h2><p>Nama pengguna · {{ auth()->user()->username }}</p><small>{{ ucfirst(auth()->user()->role->value) }} · Hubungi Tata Usaha untuk koreksi data identitas sekolah.</small><label>Nama<input name="name" type="text" value="{{ old('name', auth()->user()->name) }}"></label>
<label>Surel<input name="email" type="email" value="{{ old('email', auth()->user()->email) }}"></label>
<button data-busy-label="Menyimpan...">Simpan profil</button></form>
@endsection
