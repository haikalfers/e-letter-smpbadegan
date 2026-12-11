@extends('layout')
@section('content')
<h1>Profil saya</h1>
<form method="post" action="{{ route('profile.update') }}">@csrf @method('PATCH')
<label>Nama<input name="name" type="text" value="{{ old('name', auth()->user()->name) }}"></label>
<label>Surel<input name="email" type="email" value="{{ old('email', auth()->user()->email) }}"></label>
<button>Simpan profil</button></form>
@endsection
