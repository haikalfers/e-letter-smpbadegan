<?php

namespace App\Livewire;

use App\Enums\Role;
use App\Models\User;
use Livewire\Component;
use Livewire\WithPagination;

class UserTable extends Component
{
    use WithPagination;

    public string $role = 'siswa';

    public string $search = '';

    public string $className = '';

    public string $active = '';

    public function resetFilters(): void
    {
        $this->reset('search', 'className', 'active');
        $this->resetPage();
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        abort_unless(auth()->user()?->role === Role::Admin && in_array($this->role, ['guru', 'siswa', 'deleted'], true), 403);
        $term = '%'.$this->search.'%';
        $users = User::with(['studentProfile', 'teacherProfile'])->when($this->role === 'deleted', fn ($q) => $q->onlyTrashed()->whereIn('role', ['siswa', 'guru']), fn ($q) => $q->where('role', $this->role))
            ->where(fn ($q) => $q->where('name', 'like', $term)->orWhere('username', 'like', $term)
                ->orWhereHas('studentProfile', fn ($p) => $p->where('nis', 'like', $term))
                ->orWhereHas('teacherProfile', fn ($p) => $p->where('nip', 'like', $term)))
            ->when($this->role === 'siswa' && $this->className !== '', fn ($q) => $q->whereHas('studentProfile', fn ($p) => $p->where('class_name', $this->className)))
            ->when($this->active !== '', fn ($q) => $q->where('is_active', $this->active === '1'))
            ->orderBy('name')->orderBy('id')->paginate(15);

        return view('livewire.user-table', compact('users'));
    }
}
