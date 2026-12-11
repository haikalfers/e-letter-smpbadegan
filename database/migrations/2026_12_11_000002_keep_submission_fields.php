<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('letter_requests', fn (Blueprint $table) => $table->json('submitted_fields')->nullable());
    }

    public function down(): void
    {
        Schema::table('letter_requests', fn (Blueprint $table) => $table->dropColumn('submitted_fields'));
    }
};
