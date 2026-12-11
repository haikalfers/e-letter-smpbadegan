<section><h2>Isian formulir</h2>
@foreach($fields as $i=>$field)<fieldset class="space-y-2 border bg-white p-4"><legend>Isian {{ $i+1 }}</legend>
@foreach(['label'=>'Label','key'=>'Kunci isian'] as $attr=>$label)<label>{{ $label }}<input wire:model="fields.{{ $i }}.{{ $attr }}" name="fields_schema[{{ $i }}][{{ $attr }}]" value="{{ $field[$attr] }}"></label>@endforeach
<label>Tipe<select wire:model.live="fields.{{ $i }}.type" name="fields_schema[{{ $i }}][type]">@foreach(['text'=>'Teks','textarea'=>'Paragraf','number'=>'Angka','date'=>'Tanggal','select'=>'Pilihan','file'=>'Berkas'] as $value=>$label)<option value="{{ $value }}" @selected($field['type']===$value)>{{ $label }}</option>@endforeach</select></label>
@if($field['type']==='select')<label>Pilihan (satu per baris)<textarea wire:model="fields.{{ $i }}.options" name="fields_schema[{{ $i }}][options]">{{ $field['options'] }}</textarea></label>@endif
<label><input type="checkbox" wire:model="fields.{{ $i }}.required" name="fields_schema[{{ $i }}][required]" value="1" @checked($field['required']??false)> Wajib diisi</label>
<button type="button" wire:click="move({{ $i }},-1)">Naik</button> <button type="button" wire:click="move({{ $i }},1)">Turun</button> <button type="button" wire:click="remove({{ $i }})">Hapus isian</button></fieldset>@endforeach
<button type="button" wire:click="add">Tambah isian</button></section>
