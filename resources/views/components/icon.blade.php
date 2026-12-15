@props(['name'])
<span aria-hidden="true" class="icon">{!! file_get_contents(resource_path('icons/'.basename($name).'.svg')) !!}</span>
