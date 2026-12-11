<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AccountPassword
{
    public static function generate(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        do {
            $password = '';
            for ($i = 0; $i < 10; $i++) {
                $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (! preg_match('/[2-9]/', $password) || ! preg_match('/[a-z]/i', $password));

        return $password;
    }

    /** Persist pending account changes and invalidate sessions while holding the user's row lock. */
    public static function revoke(User $user): void
    {
        $user->auth_version++;
        $user->remember_token = Str::random(60);
        $user->save();

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))
                ->where('user_id', $user->id)->delete();
        }
    }

    public static function reset(User $user): string
    {
        $password = self::generate();
        DB::transaction(function () use ($user, $password) {
            $user = User::lockForUpdate()->findOrFail($user->id);
            $user->fill(['password' => $password, 'must_change_password' => true]);
            self::revoke($user);
            Audit::record('user.password_reset', $user);
        });

        return $password;
    }
}
