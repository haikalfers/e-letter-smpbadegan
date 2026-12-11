<?php

use App\Enums\RequestStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nis')->unique();
            $table->string('nisn')->nullable()->unique();
            $table->string('class_name')->nullable()->index();
            $table->enum('gender', ['L', 'P'])->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('parent_name')->nullable();
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        Schema::create('teacher_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('nip')->nullable()->unique();
            $table->string('nuptk')->nullable();
            $table->string('position')->nullable();
            $table->string('rank_group')->nullable();
            $table->string('subject')->nullable();
            $table->string('phone')->nullable();
            $table->timestamps();
        });

        Schema::create('letter_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('code', 20);
            $table->enum('target_role', ['siswa', 'guru', 'semua']);
            $table->text('description')->nullable();
            $table->json('fields_schema');
            $table->longText('template');
            $table->boolean('requires_attachment')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('letter_requests', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('letter_type_id')->index()->constrained()->restrictOnDelete();
            $table->json('form_data');
            $table->enum('status', array_column(RequestStatus::cases(), 'value'));
            $table->text('status_note')->nullable();
            $table->timestamp('submitted_at');
            $table->string('letter_number')->nullable()->unique();
            $table->unsignedInteger('letter_sequence')->nullable();
            $table->longText('rendered_content')->nullable();
            $table->timestamp('issued_at')->nullable()->index();
            $table->foreignId('issued_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('pdf_path')->nullable();
            $table->index(['user_id', 'status']);
            $table->index(['status', 'submitted_at']);
            $table->timestamps();
        });

        Schema::create('request_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_request_id')->constrained()->cascadeOnDelete();
            $table->string('field_key')->nullable();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->timestamps();
        });

        Schema::create('request_status_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_request_id')->index()->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('incoming_letters', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('agenda_number');
            $table->unique(['year', 'agenda_number']);
            $table->string('letter_number');
            $table->string('sender');
            $table->date('letter_date');
            $table->date('received_date');
            $table->string('subject');
            $table->text('notes')->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('outgoing_letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_number')->unique();
            $table->string('destination');
            $table->date('letter_date');
            $table->string('subject');
            $table->text('notes')->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
        });

        Schema::create('number_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('scope');
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->unique(['scope', 'year']);
            $table->timestamps();
        });

        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('action')->index();
            $table->nullableMorphs('subject');
            $table->json('properties')->nullable();
            $table->ipAddress('ip_address')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('school_settings');
        Schema::dropIfExists('number_sequences');
        Schema::dropIfExists('outgoing_letters');
        Schema::dropIfExists('incoming_letters');
        Schema::dropIfExists('request_status_logs');
        Schema::dropIfExists('request_attachments');
        Schema::dropIfExists('letter_requests');
        Schema::dropIfExists('letter_types');
        Schema::dropIfExists('teacher_profiles');
        Schema::dropIfExists('student_profiles');
    }
};
