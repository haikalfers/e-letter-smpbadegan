<div class="space-y-4">
<div><button wire:click="$set('role','siswa')" aria-pressed="{{ $role==='siswa'?'true':'false' }}">Siswa</button>
<button wire:click="$set('role','guru')" aria-pressed="{{ $role==='guru'?'true':'false' }}">Guru</button>
<button wire:click="$set('role','deleted')" aria-pressed="{{ $role==='deleted'?'true':'false' }}">Dihapus</button></div>
<label>Cari nama, NIS atau NIP<input wire:model.live.debounce.350ms="search"></label>
@if($role==='siswa')<label>Kelas<input wire:model.live.debounce.350ms="className"></label>@endif
<label>Status akun<select wire:model.live="active"><option value="">Semua</option><option value="1">Aktif</option><option value="0">Nonaktif</option></select></label>
@if($role!=='deleted')<a class="button" href="{{ route('users.create',['role'=>$role]) }}">Tambah {{ $role }}</a>@endif
<a href="{{ route('users.create',['role'=>'admin']) }}">Tambah admin</a>
<div class="table-wrap"><table><thead><tr><th>Nama</th><th>Identitas</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($users as $user)<tr><td>{{ $user->name }}</td><td>{{ $user->studentProfile?->nis ?? $user->teacherProfile?->nip ?? $user->username }}</td><td>{{ $user->is_active?'Aktif':'Nonaktif' }}</td><td>@if($user->trashed())<form method="post" action="{{ route('users.restore',$user->id) }}">@csrf<button>Pulihkan</button></form>@else<a href="{{ route('users.edit',$user) }}">Kelola</a>@endif</td></tr>
@empty<tr><td colspan="4">Tidak ada akun yang sesuai.</td></tr>@endforelse
</tbody></table></div>{{ $users->links() }}</div>
