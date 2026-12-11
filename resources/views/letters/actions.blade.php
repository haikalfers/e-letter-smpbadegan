@can('process',$letter)
@if(in_array($letter->status->value,['diproses','diajukan']))<a class="button" href="{{ route('letters.preview',$letter) }}">Pratinjau penerbitan</a>@endif
@if($letter->status->value==='selesai')<form method="post" action="{{ route('letters.reissue',$letter) }}">@csrf<button>Terbitkan ulang PDF</button></form>@endif
@endcan
@can('download',$letter)<a class="button" href="{{ route('letters.download',$letter) }}">Unduh PDF · {{ $letter->letter_number }}</a>@endcan
