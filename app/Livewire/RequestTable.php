<?php

namespace App\Livewire;

use App\Enums\Role;
use App\Models\LetterRequest;
use App\Models\LetterType;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class RequestTable extends Component
{
    use WithPagination;

    #[Locked]
    public bool $archive = false;

    public string $search = '';

    #[Url]
    public string $status = '';

    public string $type = '';

    public string $from = '';

    public string $until = '';

    public string $requester = '';

    public function resetFilters(): void
    {
        $this->reset('search', 'requester', 'status', 'type', 'from', 'until');
        $this->resetPage();
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();
        abort_unless($user, 403);
        $admin = $user->role === Role::Admin;
        abort_if($this->archive && ! $admin, 403);
        $query = LetterRequest::with('user', 'letterType');
        if (! $admin) {
            $query->where('user_id', $user->id);
        }
        if ($this->archive) {
            $query->where('status', 'selesai');
        }
        $date = $this->archive ? 'issued_at' : 'submitted_at';
        $query->when($this->status, fn ($q, $v) => $q->where('status', $v))
            ->when($this->type, fn ($q, $v) => $q->where('letter_type_id', $v))
            ->when($this->from, fn ($q, $v) => $q->whereDate($date, '>=', $v))
            ->when($this->until, fn ($q, $v) => $q->whereDate($date, '<=', $v))
            ->when($this->requester, fn ($q, $v) => $q->whereHas('user', fn ($p) => $p->where('name', 'like', '%'.$v.'%')))
            ->when($this->search, function ($q, $v) {
                $like = '%'.$v.'%';
                $q->where(fn ($s) => $s->where('ticket_code', 'like', $like)->orWhere('letter_number', 'like', $like)
                    ->orWhere('form_data', 'like', $like)->orWhereHas('letterType', fn ($p) => $p->where('name', 'like', $like))
                    ->orWhereHas('user', fn ($p) => $p->where('name', 'like', $like)));
            });

        return view('livewire.request-table', ['letters' => $query->latest($date)->orderByDesc('id')->paginate(15), 'types' => LetterType::withTrashed()->when(! $admin, fn ($q) => $q->whereIn('target_role', ['semua', $user->role->value]))->orderBy('name')->get(), 'admin' => $admin]);
    }
}
