<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Fresh installations already use the complete identity schema.
        if (Schema::hasColumn('users', 'username')) {
            return;
        }
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable()->unique();
            $table->enum('role', ['admin', 'guru', 'siswa'])->default('siswa')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('must_change_password')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->softDeletes();
            $table->string('email')->nullable()->change();
        });
        // Preparation accounts lack verified school identities. TU must review them.
        DB::table('users')->orderBy('id')->chunkById(100, function ($users) {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->update(['username' => 'legacy-'.$user->id, 'is_active' => false]);
            }
        });
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        // Preserve identity fields and migrated accounts on rollback.
    }
};
