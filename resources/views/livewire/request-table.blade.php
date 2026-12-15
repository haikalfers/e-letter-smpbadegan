<div class="space-y-4"><x-filters>
<label>Cari pengajuan<input wire:model.live.debounce.350ms="search"></label>
@if($admin)<label>Nama pemohon<input wire:model.live.debounce.350ms="requester"></label>@endif
<label>Jenis surat<select wire:model.live="type"><option value="">Semua</option>@foreach($types as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></label>
@unless($archive)<label>Status<select wire:model.live="status"><option value="">Semua</option>@foreach(App\Enums\RequestStatus::cases() as $item)<option value="{{ $item->value }}">{{ ucfirst(str_replace('_',' ',$item->value)) }}</option>@endforeach</select></label>@endunless
<label>Dari tanggal<input type="date" wire:model.live="from"></label><label>Sampai tanggal<input type="date" wire:model.live="until"></label></x-filters>
<x-table class="compact">
    <thead><tr><th>Tiket</th><th>Pemohon</th><th>Jenis surat</th><th>Status</th><th>Nomor surat</th></tr></thead>
    <tbody>
        @forelse($letters as $row)
            <tr wire:key="request-{{ $row->id }}">
                <td><a href="{{ route('requests.show',$row) }}">{{ $row->ticket_code }}</a>
                    <small>{{ ($archive ? $row->issued_at : $row->submitted_at)?->format('d/m/Y') }}</small></td>
                <td @unless($admin) class="mobile-optional" @endunless>{{ $row->user->name }}</td>
                <td>{{ $row->letterType->name }}</td>
                <td><x-status :status="$row->status" /></td>
                <td @unless($row->letter_number) class="mobile-optional" @endunless>
                    @if($archive || (!$admin && $row->status->value==='selesai' && auth()->user()->can('download',$row)))
                        <a class="table-action" href="{{ route('letters.download',$row) }}">
                            <x-icon name="download" /> {{ $row->letter_number }}
                        </a>
                    @else
                        {{ $row->letter_number ?? '—' }}
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5"><x-empty>Tidak ada pengajuan yang sesuai.</x-empty></td></tr>
        @endforelse
    </tbody>
</x-table>
{{ $letters->onEachSide(1)->links('components.pagination',['reactive'=>true]) }}</div>
