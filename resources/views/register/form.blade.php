@extends('layout')
@section('content')<h1>{{ $title }}</h1>@if($record->is_cancelled)<p>Status: Dibatalkan</p>@endif<form method="post" enctype="multipart/form-data" action="{{ $record->exists?route($prefix.'.update',$record):route($prefix.'.store') }}">@csrf @if($record->exists) @method('PUT') @endif
<fieldset class="panel fields" @disabled($record->is_cancelled)>
@if($prefix==='outgoing' && !$record->exists)
<label><input type="checkbox" name="automatic_number" value="1" @checked(old('automatic_number'))> Ambil nomor berikutnya saat menyimpan</label>
<label>Kode klasifikasi untuk nomor otomatis<input name="classification_code" maxlength="20" value="{{ old('classification_code') }}"></label>
@endif
@foreach(['letter_number'=>'Nomor surat',$party=>$label,'subject'=>'Perihal','letter_date'=>'Tanggal surat'] as $key=>$text)<label>{{ $text }}<input name="{{ $key }}" type="{{ $key==='letter_date'?'date':'text' }}" value="{{ old($key,$record->$key) }}"></label>@endforeach
@if($prefix==='incoming')<label>Tanggal diterima<input name="received_date" type="date" value="{{ old('received_date',$record->received_date) }}"></label>@endif
<label>Catatan<textarea name="notes">{{ old('notes',$record->notes) }}</textarea></label><label>Pindaian surat (PDF/JPG/PNG, maksimal 2 MB)<input type="file" name="scan" accept=".jpg,.jpeg,.pdf,.png"></label>@unless($record->is_cancelled)<button data-busy-label="Menyimpan...">Simpan</button>@endunless</fieldset></form>
@if($record->file_path)<a href="{{ route($prefix.'.download',$record) }}">Unduh berkas tersimpan</a>@endif
@if($record->exists && !$record->is_cancelled)<form method="post" action="{{ route($prefix.'.destroy',$record) }}" data-confirm="Batalkan surat ini?">@csrf @method('DELETE')<button class="danger">Batalkan surat</button></form>@endif @endsection
