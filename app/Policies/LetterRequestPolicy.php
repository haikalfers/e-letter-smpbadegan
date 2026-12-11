<?php

namespace App\Policies;

use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\LetterRequest;
use App\Models\User;

class LetterRequestPolicy
{
    public function view(User $user, LetterRequest $letter): bool
    {
        return $user->role === Role::Admin || $user->id === $letter->user_id;
    }

    public function revise(User $user, LetterRequest $letter): bool
    {
        return $user->id === $letter->user_id && $letter->status === RequestStatus::PerluRevisi;
    }

    public function cancel(User $user, LetterRequest $letter): bool
    {
        return $user->id === $letter->user_id && $letter->status === RequestStatus::Diajukan;
    }

    public function process(User $user, LetterRequest $letter): bool
    {
        return $user->role === Role::Admin;
    }

    public function download(User $user, LetterRequest $letter): bool
    {
        return $this->view($user, $letter) && $letter->status === RequestStatus::Selesai;
    }
}
