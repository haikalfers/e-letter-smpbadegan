@extends('layout')
@section('content')<h1>{{ $type->exists?'Kelola':'Tambah' }} jenis surat</h1>
<form method="post" action="{{ $type->exists?route('types.update',$type):route('types.store') }}">@csrf @if($type->exists) @method('PUT') @endif
@foreach(['name'=>'Nama','slug'=>'Slug','code'=>'Kode klasifikasi','description'=>'Keterangan','sort_order'=>'Urutan'] as $key=>$label)<label>{{ $label }}<input name="{{ $key }}" value="{{ old($key,$type->$key) }}"></label>@endforeach
<label>Pemohon<select name="target_role">@foreach(['siswa','guru','semua'] as $role)<option @selected(old('target_role',$type->target_role)===$role)>{{ $role }}</option>@endforeach</select></label>
@foreach(['is_active'=>'Aktif','requires_attachment'=>'Wajib melampirkan berkas'] as $key=>$label)<label><input type="checkbox" name="{{ $key }}" value="1" @checked(old($key,$type->$key))> {{ $label }}</label>@endforeach
<livewire:field-builder :fields="old('fields_schema',$type->fields_schema ?? [])" />
<details><summary>Panduan template</summary>
<p>Format teks: [b]tebal[/b], [i]miring[/i], [u]garis bawah[/u], [tengah]rata tengah[/tengah].</p>
@verbatim<p>Data tersedia: {{nama}}, {{username}}, {{nis}}, {{nisn}}, {{nip}}, {{kelas}}, {{jabatan}}, {{nomor_surat}}, {{tanggal_surat}}, {{kota}}, {{nama_kepsek}}, {{nip_kepsek}}, {{jabatan_kepsek}}.</p>
<p>Gunakan kunci isian formulir di dalam kurung kurawal ganda, misalnya {{tanggal_izin}}.</p>@endverbatim
</details>
<label>Isi template<textarea name="template" rows="10">{{ old('template',$type->template) }}</textarea></label>
<button type="submit" formaction="{{ route('types.preview',$type->exists?$type:[]) }}" formtarget="_blank">Pratinjau draf</button> <button>Simpan jenis surat</button></form>
@if($type->exists)
@includeIf('types.preview')
<form method="post" action="{{ route('types.destroy',$type) }}" onsubmit="return confirm('Hapus jenis surat ini?')">@csrf @method('DELETE')<button>Hapus jenis surat</button></form>@endif
@endsection
