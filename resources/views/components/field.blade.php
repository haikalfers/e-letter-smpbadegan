@props(['name','label','value'=>''])
<label>{{ $label }}<input name="{{ $name }}" value="{{ old($name,$value) }}" {{ $attributes }}>
    @error($name)<small class="text-red-800">{{ $message }}</small>@enderror
</label>
