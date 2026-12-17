@extends('layout')
@section('content')
<h1>{{ $letter?'Perbaiki pengajuan':'Ajukan surat' }}</h1>
@unless($letter)<form class="panel max-w-3xl" method="get"><h2>Pilih layanan</h2><small>Pilih jenis surat lalu lanjutkan untuk melihat persyaratan.</small>
@if($admin)<label>Pemohon<select name="user_id" onchange="this.form.submit()"><option value="">Pilih pemohon</option>@foreach($users as $person)<option value="{{ $person->id }}" @selected($owner?->id===$person->id)>{{ $person->name }} · {{ $person->username }}</option>@endforeach</select></label>@endif
@if($owner)<label>Jenis surat<select name="letter_type_id"><option value="">Pilih jenis surat</option>@foreach($types as $item)<option value="{{ $item->id }}" @selected($type?->id===$item->id)>{{ $item->name }}</option>@endforeach</select></label>@endif<button>Lanjutkan</button></form>@endunless
@if($type)<h2>{{ $type->name }}</h2><p>{{ $type->description }}</p>@if($letter)<p class="warning">Catatan TU: {{ $letter->status_note }}</p>@endif
<form class="panel max-w-3xl" method="post" enctype="multipart/form-data" action="{{ $letter?route('requests.update',$letter):route('requests.store') }}">@csrf @if($letter) @method('PUT') @endif
<input type="hidden" name="letter_type_id" value="{{ $type->id }}"><input type="hidden" name="user_id" value="{{ $owner->id }}">
@foreach($fields as $field)<label>{{ $field['label'] }} {{ $field['required']?'(wajib)':'' }}
@php($key=$field['key'])
@php($value=old('data.'.$key,$letter?->form_data[$key]??''))
@switch($field['type'])
@case('select')<select name="data[{{ $key }}]"><option value="">Pilih</option>@foreach($field['options'] as $option)<option @selected($value===$option)>{{ $option }}</option>@endforeach</select>@break
@case('textarea')<textarea name="data[{{ $key }}]">{{ $value }}</textarea>@break
@case('file')<input type="file" accept=".pdf,.jpg,.jpeg,.png" name="uploads[{{ $key }}]"><small>PDF, JPG atau PNG, maksimal 2 MB. {{ $letter?'Kosongkan untuk memakai berkas sebelumnya.':'' }}</small>@break
@default<input type="{{ $field['type'] }}" name="data[{{ $key }}]" value="{{ $value }}" @if($field['type']==='number') step="any" @endif>
@endswitch
@error(($field['type']==='file'?'uploads.':'data.').$key)<small class="text-red-800">{{ $message }}</small>@enderror
</label>@endforeach
<button data-busy-label="Memproses...">Kirim pengajuan</button></form>@endif
@endsection
