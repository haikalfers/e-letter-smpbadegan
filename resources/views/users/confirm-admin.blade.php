@extends('layout')
@section('content')
<h1>Konfirmasi akun admin</h1>
<p>{{ $data['name'] }} ({{ $data['username'] }}) akan dapat mengelola pengguna, menerbitkan surat, dan mengubah pengaturan sekolah.</p>
<form method="post" action="{{ route('users.store') }}">@csrf
@foreach($data as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
<input type="hidden" name="confirm_admin" value="1">
<label>Kata sandi Anda<input type="password" name="current_password" autocomplete="current-password" required></label>
<button>Buat akun admin</button> <a href="{{ route('users.index') }}">Batal</a>
</form>
@endsection
