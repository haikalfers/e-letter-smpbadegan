@extends('layout')
@section('content')<h1>{{ $type->exists?'Kelola':'Tambah' }} jenis surat</h1>
<div class="actions">
    <a href="#info">1. Informasi jenis surat</a>
    <a href="#builder">2. Formulir pengajuan</a>
    <a href="#editor">3. Template dan pratinjau</a>
</div>
<form id="type-form" method="post" action="{{ $type->exists?route('types.update',$type):route('types.store') }}">@csrf @if($type->exists) @method('PUT') @endif
<section class="panel" id="info">
<h2>Informasi jenis surat</h2>
<div class="fields">
@foreach(['name'=>'Nama','slug'=>'Identitas URL (otomatis jika kosong)','code'=>'Kode klasifikasi','description'=>'Keterangan','sort_order'=>'Urutan'] as $key=>$label)<x-field :name="$key" :label="$label" :value="$type->$key" />@endforeach
<label>Pemohon<select name="target_role">@foreach(['siswa','guru','semua'] as $role)<option @selected(old('target_role',$type->target_role)===$role)>{{ $role }}</option>@endforeach</select></label>
@foreach(['is_active'=>'Aktif','requires_attachment'=>'Wajib melampirkan berkas'] as $key=>$label)<label><input type="checkbox" name="{{ $key }}" value="1" @checked(old($key,$type->$key))> {{ $label }}</label>@endforeach
</div>
</section>
<section id="builder">
<h2>Formulir pengajuan</h2>
<small>Gunakan kunci unik berupa huruf kecil, angka, dan garis bawah. Awali dengan huruf. Pertahankan kunci yang sudah digunakan dalam template.</small>
<livewire:field-builder :fields="old('fields_schema',$type->fields_schema ?? [])" />
</section>
<section class="panel" id="editor">
<h2>Template dan pratinjau</h2>
<details><summary>Panduan template</summary>
<p>Format teks: [b]tebal[/b], [i]miring[/i], [u]garis bawah[/u], [tengah]rata tengah[/tengah].</p>
@verbatim<p>Data tersedia: {{nama}}, {{username}}, {{nis}}, {{nisn}}, {{nip}}, {{kelas}}, {{jabatan}}, {{nomor_surat}}, {{tanggal_surat}}, {{kota}}, {{nama_kepsek}}, {{nip_kepsek}}, {{jabatan_kepsek}}.</p>
<p>Gunakan kunci isian formulir di dalam kurung kurawal ganda, misalnya {{tanggal_izin}}.</p>@endverbatim
</details>
<div class="actions" role="group" aria-label="Format teks">
    @foreach(['b'=>'Tebal','i'=>'Miring','u'=>'Garis bawah','tengah'=>'Rata tengah'] as $tag=>$text)
        <button type="button" class="secondary" data-format="{{ $tag }}">{{ $text }}</button>
    @endforeach
    <label>Sisipkan data
        <select id="placeholder">
            <option value="">Pilih data</option>
            <optgroup label="Data sistem">
                @foreach(App\Services\LetterRenderService::PLACEHOLDERS as $key)
                    <option value="{{ $key }}">{{ str_replace('_',' ',$key) }}</option>
                @endforeach
            </optgroup>
            <optgroup label="Isian formulir" id="dynamic-options"></optgroup>
        </select>
    </label>
</div>
<label>Isi template<textarea name="template" rows="14">{{ old('template',$type->template) }}</textarea>@error('template')<small class="text-red-800">{{ $message }}</small>@enderror</label>
</section>
<div class="actions sticky bottom-0 bg-white border-t p-3"><button class="secondary" type="submit" formaction="{{ route('types.preview',$type->exists?$type:[]) }}" formtarget="_blank">Pratinjau draf</button> <button data-busy-label="Menyimpan...">Simpan jenis surat</button></div></form>
@if($type->exists)
@includeIf('types.preview')
<form method="post" action="{{ route('types.destroy',$type) }}" data-confirm="Hapus jenis surat ini?">@csrf @method('DELETE')<button class="danger">Hapus jenis surat</button></form>@endif
@endsection
