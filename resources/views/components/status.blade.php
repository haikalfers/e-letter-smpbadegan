@props(['status'])
<span class="badge {{ $status->value }}">{{ ucfirst(str_replace('_',' ',$status->value)) }}</span>
