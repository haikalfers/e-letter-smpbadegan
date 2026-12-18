<div class="space-y-4">
<div class="tabs"><button wire:click="$set('role','siswa')" aria-pressed="{{ $role==='siswa'?'true':'false' }}">Siswa</button>
<button wire:click="$set('role','guru')" aria-pressed="{{ $role==='guru'?'true':'false' }}">Guru</button>
<button wire:click="$set('role','deleted')" aria-pressed="{{ $role==='deleted'?'true':'false' }}">Dihapus</button></div>
<x-filters><label>Cari nama, NIS atau NIP<input wire:model.live.debounce.350ms="search"></label>
@if($role==='siswa')<label>Kelas<input wire:model.live.debounce.350ms="className"></label>@endif
<label>Status akun<select wire:model.live="active"><option value="">Semua</option><option value="1">Aktif</option><option value="0">Nonaktif</option></select></label></x-filters>
<div class="actions">@if($role!=='deleted')<a class="button" href="{{ route('users.create',['role'=>$role]) }}">Tambah {{ $role }}</a>@endif
<a href="{{ route('users.create',['role'=>'admin']) }}">Tambah admin</a></div>
<small wire:loading.delay wire:target="search,role,className,active,resetFilters" aria-live="polite">Memuat hasil...</small>
<x-table class="compact">
    <thead><tr><th>Nama</th><th>Identitas</th><th>Status</th><th>Tindakan</th></tr></thead>
    <tbody>
        @forelse($users as $user)
            <tr wire:key="user-{{ $user->id }}">
                <td><strong>{{ $user->name }}</strong><small>{{ $user->username }}</small></td>
                <td>{{ $user->studentProfile?->nis ?? $user->teacherProfile?->nip ?? '—' }}</td>
                <td>
                    <span class="badge {{ $user->is_active ? 'selesai' : 'dibatalkan' }}">
                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </td>
                <td>
                    @if($user->trashed())
                        <form method="post" action="{{ route('users.restore',$user->id) }}">@csrf
                            <button data-confirm="Pulihkan akun ini?">Pulihkan</button>
                        </form>
                    @else
                        <a class="table-action" href="{{ route('users.edit',$user) }}">Kelola <x-icon name="arrow-right" /></a>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><x-empty>{{ ($search !== '' || $className !== '' || $active !== '') ? 'Tidak ada akun yang sesuai. Coba reset filter.' : 'Tidak ada akun dalam kategori ini.' }}</x-empty></td></tr>
        @endforelse
    </tbody>
</x-table>
{{ $users->onEachSide(1)->links('components.pagination',['reactive'=>true]) }}</div>
