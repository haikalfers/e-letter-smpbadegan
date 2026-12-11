<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['incoming_letters', 'outgoing_letters'] as $table) {
            Schema::table($table, fn (Blueprint $schema) => $schema->boolean('is_cancelled')->default(false));
        }
    }

    public function down(): void
    {
        foreach (['incoming_letters', 'outgoing_letters'] as $table) {
            Schema::table($table, fn (Blueprint $schema) => $schema->dropColumn('is_cancelled'));
        }
    }
};
