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

    public static function reset(User $user): string
    {
        $password = self::generate();
        DB::transaction(function () use ($user, $password) {
            $user->update(['password' => $password, 'must_change_password' => true, 'remember_token' => Str::random(60)]);
            DB::table('sessions')->where('user_id', $user->id)->delete();
            Audit::record('user.password_reset', $user);
        });
        return $password;
    }
}
