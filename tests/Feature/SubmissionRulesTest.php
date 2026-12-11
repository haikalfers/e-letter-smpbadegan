<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use App\Services\RequestWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubmissionRulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_size_type_and_snapshot_rules_survive_template_changes(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $type = LetterType::create(['name' => 'Izin', 'slug' => 'izin', 'code' => 'IZ', 'target_role' => 'siswa',
            'fields_schema' => [['type' => 'number', 'label' => 'Durasi', 'key' => 'durasi', 'required' => true]], 'template' => '{{nama}}', 'requires_attachment' => true, 'is_active' => true]);
        $payload = ['letter_type_id' => $type->id, 'data' => ['durasi' => 2]];
        $this->actingAs($owner)->post(route('requests.store'), $payload + ['uploads' => ['general_attachment' => UploadedFile::fake()->create('notes.txt', 1, 'text/plain')]])->assertSessionHasErrors('uploads.general_attachment');
        $this->post(route('requests.store'), $payload + ['uploads' => ['general_attachment' => UploadedFile::fake()->image('large.jpg')->size(2049)]])->assertSessionHasErrors('uploads.general_attachment');
        $this->post(route('requests.store'), $payload + ['uploads' => ['general_attachment' => UploadedFile::fake()->image('page.jpg')]])->assertSessionHasNoErrors();
        $letter = LetterRequest::firstOrFail();
        $this->actingAs($admin)->post(route('requests.process', $letter), ['status' => 'diproses'])->assertSessionHasNoErrors();
        $this->post(route('requests.process', $letter), ['status' => 'perlu_revisi', 'note' => 'Ubah durasi'])->assertSessionHasNoErrors();
        $type->update(['fields_schema' => [], 'is_active' => false]);
        $this->actingAs($owner)->get(route('requests.edit', $letter))->assertOk()->assertSee('Durasi');
        $this->put(route('requests.update', $letter))->assertSessionHasErrors('data.durasi');
        $this->put(route('requests.update', $letter), ['data' => ['durasi' => 3]])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('requests.process', $letter), ['status' => 'ditolak', 'note' => 'Tidak sesuai'])->assertSessionHasNoErrors();
        $this->assertEquals(RequestStatus::Ditolak, $letter->fresh()->status);
        $this->post(route('letters.issue', $letter), ['confirmed' => 1])->assertSessionHasErrors('status');
        $this->assertNull($letter->fresh()->letter_number);
    }

    public function test_failed_transition_rolls_back_log_and_edits(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $type = LetterType::create(['name' => 'Aktif', 'slug' => 'aktif', 'code' => 'SA', 'target_role' => 'semua', 'fields_schema' => [], 'template' => '{{nama}}']);
        $service = app(RequestWorkflowService::class);
        $letter = $service->submit($admin, User::factory()->create(), $type, [], fn () => null);
        try {
            $service->transition($letter, RequestStatus::Diproses, $admin, null, function ($record) {
                $record->update(['status_note' => 'partial']);
                throw new \RuntimeException('simulated failure');
            });
            $this->fail('Expected a rollback');
        } catch (\RuntimeException $e) {
            $this->assertEquals('simulated failure', $e->getMessage());
        }
        $this->assertNull($letter->fresh()->status_note);
        $this->assertEquals(RequestStatus::Diajukan, $letter->fresh()->status);
        $this->assertEquals(1, $letter->logs()->count());
    }

    public function test_repeated_login_attempts_are_limited_and_self_service_routes_absent(): void
    {
        $user = User::factory()->create();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['username' => $user->username, 'password' => 'incorrect'])->assertSessionHasErrors('username');
        }
        $this->post('/login', ['username' => $user->username, 'password' => 'password'])->assertSessionHasErrors('username');
        $this->assertGuest();
        foreach (['/register', '/forgot-password', '/reset-password/token'] as $path) {
            $this->get($path)->assertNotFound();
        }
    }
}
