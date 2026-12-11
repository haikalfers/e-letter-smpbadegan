@extends('layout')
@section('content')
<h1>Masuk ke E-Surat</h1>
<form method="post" action="{{ route('login') }}">@csrf 
<label>Nama pengguna (NIS/NIP)<input name="username" type="text" value="{{ old('username') }}"></label>
<label>Kata sandi<input name="password" type="password" ></label>
<button>Masuk</button></form>
@endsection
