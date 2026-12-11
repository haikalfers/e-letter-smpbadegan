<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        if (User::withTrashed()->where('username', 'admin')->exists()) {
            return;
        }
        $password = config('school.admin_password');
        throw_unless(is_string($password) && strlen($password) >= 8, \RuntimeException::class, 'Tetapkan ADMIN_PASSWORD minimal 8 karakter.');
        User::create(['name' => 'Tata Usaha', 'username' => 'admin', 'password' => $password, 'role' => 'admin']);
    }
}
