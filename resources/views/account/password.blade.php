@extends('layout')
@section('content')
<h1>Ubah kata sandi</h1>
<form method="post" action="{{ route('password.update') }}">@csrf @method('PUT')
<label>Kata sandi saat ini<input name="current_password" type="password" ></label>
<label>Kata sandi baru (minimal 8 karakter)<input name="password" type="password" ></label>
<label>Ulangi kata sandi baru<input name="password_confirmation" type="password" ></label>
<button>Simpan kata sandi</button></form>
@endsection
