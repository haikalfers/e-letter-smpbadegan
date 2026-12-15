@props(['name','label'])
<div>
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="relative">
        <input {{ $attributes }} class="!pr-14" id="{{ $name }}" name="{{ $name }}" type="password" autocomplete="{{ request()->routeIs('login') || $name === 'current_password' ? 'current-password' : 'new-password' }}">
        <x-button icon="eye" class="absolute top-px right-px quiet" aria-controls="{{ $name }}" aria-description="{{ $label }}" aria-label="Tampilkan sandi" aria-pressed="false" data-reveal><span hidden><x-icon name="eye-off" /></span></x-button>
    </div>
    @error($name)<small class="text-red-800">{{ $message }}</small>@enderror
</div>
