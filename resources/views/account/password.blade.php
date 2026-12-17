@extends('layout')
@section('content')
<h1>Ubah kata sandi</h1>
@if(auth()->user()->must_change_password)
    <p>Untuk keamanan akun, ganti kata sandi sementara sebelum menggunakan layanan E-Surat.</p>
@endif
<form class="max-w-lg" method="post" action="{{ route('password.update') }}">@csrf @method('PUT')
<x-password name="current_password" label="Kata sandi saat ini" />
<x-password name="password" label="Kata sandi baru (minimal 8 karakter)" />
<x-password name="password_confirmation" label="Ulangi kata sandi baru" />
<button data-busy-label="Menyimpan...">Simpan kata sandi</button></form>
@endsection
