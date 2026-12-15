@props(['icon'=>null])
<button {{ $attributes->merge(['type'=>'button']) }}>@if($icon)<x-icon :name="$icon" />@endif{{ $slot }}</button>
