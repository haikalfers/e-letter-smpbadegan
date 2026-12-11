<?php

namespace Tests\Feature;

use App\Models\LetterType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthorizationBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_changes_only_the_signed_in_users_editable_fields(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $profile = $owner->studentProfile()->create(['nis' => 'school-001']);
        $this->actingAs($owner)->patch(route('profile.update'), [
            'name' => 'Nama Baru', 'email' => 'updated@example.test', 'id' => $other->id,
            'role' => 'admin', 'username' => 'different', 'is_active' => false,
            'nis' => 'changed', 'must_change_password' => true, 'auth_version' => 100,
        ])->assertSessionHasNoErrors();
        $after = $owner->fresh();
        $this->assertSame('Nama Baru', $after->name);
        $this->assertSame('updated@example.test', $after->email);
        foreach (['role', 'username', 'is_active', 'must_change_password', 'auth_version'] as $attribute) {
            $this->assertSame($owner->$attribute, $after->$attribute);
        }
        $this->assertSame('school-001', $profile->fresh()->nis);
        $this->assertSame($other->name, $other->fresh()->name);
        $this->put(route('settings.update'), [])->assertForbidden();
        $this->post(route('outgoing.store'), [])->assertForbidden();
    }

    public function test_issued_files_and_administrative_actions_are_scoped_to_authorized_users(): void
    {
        Storage::fake('local');
        $student = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $type = LetterType::create(['name' => 'Test', 'slug' => 'test', 'target_role' => 'siswa', 'code' => 'T',
            'fields_schema' => [], 'template' => '{{nama}}', 'requires_attachment' => true]);
        $this->actingAs($student)->post(route('requests.store'), ['letter_type_id' => $type->id,
            'uploads' => ['general_attachment' => UploadedFile::fake()->image('test.png')]])->assertSessionHasNoErrors();
        $letter = $student->requests()->firstOrFail();
        $this->actingAs($admin)->post(route('letters.issue', $letter), ['confirmed' => true])->assertSessionHasNoErrors();
        $other = User::factory()->create();
        $this->actingAs($other)->get(route('requests.show', $letter))->assertForbidden();
        $this->get(route('attachments.show', $letter->attachments()->firstOrFail()))->assertForbidden();
        $this->get(route('letters.download', $letter))->assertForbidden();
        $this->post(route('letters.reissue', $letter))->assertForbidden();
        $this->actingAs($student)->get(route('letters.download', $letter))->assertDownload();
    }

    public static function accountStates(): array
    {
        return [['inactive'], ['deleted'], ['password']];
    }

    #[DataProvider('accountStates')]
    public function test_open_livewire_page_rechecks_account_on_next_update(string $state): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $login = $this->post('/login', ['username' => $admin->username, 'password' => 'password']);
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $login->getCookie($cookie)->getValue());
        $page = $this->get(route('users.index'))->assertOk()->getContent();
        $this->assertSame(1, preg_match('/wire:snapshot="([^"]+)"/', $page, $matches));
        $payload = ['components' => [['snapshot' => html_entity_decode($matches[1], ENT_QUOTES), 'updates' => ['search' => 'search'], 'calls' => []]]];
        $this->withCredentials();
        $this->postJson(route('default-livewire.update'), $payload, ['X-Livewire' => 'true'])->assertOk();
        match ($state) {
            'inactive' => $admin->update(['is_active' => false]),
            'deleted' => $admin->delete(),
            'password' => $admin->update(['must_change_password' => true]),
        };
        auth()->forgetGuards();
        $response = $this->postJson(route('default-livewire.update'), $payload, ['X-Livewire' => 'true']);
        if ($state === 'deleted') {
            $response->assertForbidden();
        } else {
            $response->assertRedirect(route($state === 'password' ? 'password.edit' : 'login'));
        }
    }
}
