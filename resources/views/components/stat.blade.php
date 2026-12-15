@props(['status','count','icon'])
<a class="panel stat" href="{{ route('requests.index',['status'=>$status->value]) }}">
    <span class="badge {{ $status->value }}"><x-icon :name="$icon" /></span>
    <span>{{ ucfirst(str_replace('_',' ',$status->value)) }}<strong>{{ $count }}</strong></span>
</a>
