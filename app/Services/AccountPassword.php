<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountPassword
{
    public static function reset(User $user): string
    {
        $password = Str::password(14);
        DB::transaction(function () use ($user, $password) {
            $user->update(['password' => $password, 'must_change_password' => true, 'remember_token' => Str::random(60)]);
            DB::table('sessions')->where('user_id', $user->id)->delete();
            Audit::record('user.password_reset', $user);
        });
        return $password;
    }
}
