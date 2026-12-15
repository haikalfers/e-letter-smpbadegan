@extends('layout')
@section('content')
<h1>Masuk ke E-Surat</h1>
<form method="post" action="{{ route('login') }}">@csrf 
<label>Nama pengguna (NIS/NIP)<input name="username" autocomplete="username" type="text" value="{{ old('username') }}"></label>
<x-password name="password" label="Kata sandi" />
<button class="w-full">Masuk</button></form>
<small>Gunakan nama pengguna dari sekolah. Jika lupa kata sandi atau mengalami kendala masuk, hubungi Tata Usaha.</small>
@endsection
