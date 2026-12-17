@extends('layout')
@section('content')<h1>Pratinjau penerbitan</h1><article class="paper">{!! $snapshot !!}</article>
<form method="post" action="{{ route('letters.issue',$letter) }}">@csrf<label><input required type="checkbox" name="confirmed" value="1"> Saya sudah memeriksa isi surat ini.</label><button data-busy-label="Menerbitkan...">Terbitkan dan selesaikan</button></form>@endsection
