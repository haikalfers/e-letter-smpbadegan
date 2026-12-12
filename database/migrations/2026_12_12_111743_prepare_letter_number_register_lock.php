<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('number_sequences')->insertOrIgnore([
            'scope' => 'letter_number_register',
            'year' => 0,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Older installations may already own this shared lock row.
    }
};
