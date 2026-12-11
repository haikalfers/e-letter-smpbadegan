@extends('layout')
@section('content')<h1>{{ $letter->letterType->name }}</h1><p>{{ $letter->ticket_code }} · {{ $letter->user->name }}</p>
<h2>Data pengajuan</h2><dl>@foreach($letter->form_data as $key=>$value)<dt class="font-semibold">{{ collect($letter->submitted_fields ?? $letter->letterType->fields_schema)->firstWhere('key',$key)['label']??$key }}</dt><dd>{{ $value }}</dd>@endforeach</dl>
@foreach($letter->attachments as $file)<p><a href="{{ route('attachments.show',$file) }}">{{ $file->original_name }}</a></p>@endforeach
<h2>Riwayat status</h2><ol>@foreach($letter->logs as $log)<li>{{ $log->created_at->format('d/m/Y H:i') }} · {{ ucfirst(str_replace('_',' ',$log->to_status->value)) }} · {{ $log->actor?->name }} {{ $log->note }}</li>@endforeach</ol>
@can('cancel',$letter)<form method="post" action="{{ route('requests.cancel',$letter) }}">@csrf<button>Batalkan pengajuan</button></form>@endcan
@can('revise',$letter)<a class="button" href="{{ route('requests.edit',$letter) }}">Perbaiki pengajuan</a>@endcan
@can('process',$letter) @if(in_array($letter->status->value,['diajukan','diproses']))
<form method="post" action="{{ route('requests.process',$letter) }}">@csrf<label>Tindakan<select name="status">@if($letter->status->value==='diajukan')<option value="diproses">Proses</option>@endif<option value="perlu_revisi">Minta revisi</option><option value="ditolak">Tolak</option></select></label><label>Catatan atau alasan<textarea name="note"></textarea></label><button>Simpan tindakan</button></form>@endif @endcan
@includeIf('letters.actions')
@endsection
