@extends('layout')
@section('content')<x-heading :title="$letter->letterType->name"><x-status :status="$letter->status" /></x-heading>
<p class="font-semibold">{{ $letter->ticket_code }}</p>
@if(in_array($letter->status->value,['perlu_revisi','ditolak']))
    <p class="warning"><strong>{{ $letter->status->value==='ditolak'?'Alasan penolakan':'Petunjuk revisi' }}</strong> · {{ $letter->status_note }}</p>
@endif
<div class="grid gap-6 xl:grid-cols-3">
<div class="space-y-6 xl:col-span-2 min-w-0">
<section class="panel">
<h2>Identitas pemohon</h2>
<p>{{ $letter->user->name }} · {{ ucfirst($letter->user->role->value) }}</p>
@can('process',$letter)<small>Nama pengguna · {{ $letter->user->username }}</small>@endcan
<h2 class="border-t pt-4">Data pengajuan</h2>
<dl class="grid gap-2 sm:grid-cols-2">@forelse($letter->form_data as $key=>$value)<dt class="font-semibold">{{ collect($letter->submitted_fields ?? $letter->letterType->fields_schema)->firstWhere('key',$key)['label']??$key }}</dt><dd>{{ $value }}</dd>@empty<dt class="text-slate-600">Tidak ada isian tambahan.</dt><dd></dd>@endforelse</dl>
<h2 class="border-t pt-4">Lampiran</h2>
@forelse($letter->attachments as $file)
    <p><a href="{{ route('attachments.show',$file) }}">{{ $file->original_name }}</a></p>
@empty
    <small>Tidak ada lampiran.</small>
@endforelse
</section>
<section class="panel">
<h2>Riwayat status</h2>
<ol class="activity-list">
    @forelse($letter->logs as $log)
        <li class="activity-event">
            <span class="activity-marker {{ $log->to_status->value }}"><x-icon :name="['diajukan'=>'inbox','perlu_revisi'=>'pen-line','diproses'=>'clock','selesai'=>'circle-check','ditolak'=>'circle-x','dibatalkan'=>'ban'][$log->to_status->value]" /></span>
            <x-status :status="$log->to_status" />
            <small>{{ $log->created_at->format('d/m/Y H:i') }} · {{ $log->actor?->name }}</small>
            {{ $log->note }}
        </li>
    @empty<li>Belum ada riwayat status.</li>@endforelse
</ol>
</section>
</div>
<div class="space-y-4 xl:row-start-1 xl:col-start-3 min-w-0">
@can('cancel',$letter)<form method="post" action="{{ route('requests.cancel',$letter) }}">@csrf<button class="danger" data-confirm="Batalkan pengajuan ini?">Batalkan pengajuan</button></form>@endcan
@can('revise',$letter)<a class="button" href="{{ route('requests.edit',$letter) }}">Perbaiki pengajuan</a>@endcan
@can('process',$letter) @if(in_array($letter->status->value,['diajukan','diproses']))
<form class="panel" method="post" action="{{ route('requests.process',$letter) }}">@csrf<h2>Kelola pengajuan</h2><label>Tindakan<select name="status">@if($letter->status->value==='diajukan')<option value="diproses">Proses</option>@endif<option value="perlu_revisi">Minta revisi</option><option value="ditolak">Tolak</option></select></label><label>Catatan atau alasan<textarea name="note"></textarea></label><button data-busy-label="Menyimpan...">Simpan tindakan</button></form>@endif @endcan
@includeIf('letters.actions')
</div></div>
@endsection
