<div class="space-y-4"><div class="grid gap-3 md:grid-cols-3">
<label>Cari pengajuan<input wire:model.live.debounce.350ms="search"></label>
@if($admin)<label>Nama pemohon<input wire:model.live.debounce.350ms="requester"></label>@endif
<label>Jenis surat<select wire:model.live="type"><option value="">Semua</option>@foreach($types as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
@unless($archive)<label>Status<select wire:model.live="status"><option value="">Semua</option>@foreach(App\Enums\RequestStatus::cases() as $item)<option value="{{ $item->value }}">{{ ucfirst(str_replace('_',' ',$item->value)) }}</option>@endforeach</select></label>@endunless
<label>Dari tanggal<input type="date" wire:model.live="from"></label><label>Sampai tanggal<input type="date" wire:model.live="until"></label></div>
<div class="table-wrap"><table><thead><tr><th>Tiket</th><th>Pemohon</th><th>Jenis surat</th><th>Status</th><th>Nomor surat</th></tr></thead><tbody>
@forelse($letters as $row)<tr><td><a href="{{ route('requests.show',$row) }}">{{ $row->ticket_code }}</a></td><td>{{ $row->user->name }}</td><td>{{ $row->letterType->name }}</td><td>{{ ucfirst(str_replace('_',' ',$row->status->value)) }}</td><td>@if($archive)<a href="{{ route('letters.download',$row) }}">{{ $row->letter_number }}</a>@else{{ $row->letter_number ?? '—' }}@endif</td></tr>@empty<tr><td colspan="5">Tidak ada pengajuan yang sesuai.</td></tr>@endforelse
</tbody></table></div>{{ $letters->links() }}</div>
