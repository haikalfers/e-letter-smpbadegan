<?php

use App\Enums\Role;
use App\Models\User;
use App\Services\AccountPassword;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:reset-admin {username}', function () {
    $admin = User::where('username', $this->argument('username'))->where('role', Role::Admin)->first();
    if (! $admin) {
        $this->error('Akun admin tidak ditemukan.');
        return 1;
    }
    $this->info('Kata sandi sementara: '.AccountPassword::reset($admin));
    return 0;
})->purpose('Atur ulang kata sandi akun admin');
