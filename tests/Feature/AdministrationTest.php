<?php

namespace Tests\Feature;

use App\Livewire\FieldBuilder;
use App\Livewire\UserTable;
use App\Models\ActivityLog;
use App\Models\IncomingLetter;
use App\Models\LetterType;
use App\Models\OutgoingLetter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdministrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creation_requires_confirmation_and_cli_reset_targets_admins_only(): void
    {
        $actor = User::factory()->create(['role' => 'admin']);
        $data = ['name' => 'TU Baru', 'username' => 'tu-baru', 'role' => 'admin'];
        $this->actingAs($actor)->post(route('users.store'), $data)->assertSee('Konfirmasi akun admin');
        $this->assertDatabaseMissing('users', ['username' => 'tu-baru']);
        $this->post(route('users.store'), $data + ['confirm_admin' => 1, 'current_password' => 'salah'])->assertSessionHasErrors('current_password');
        $this->post(route('users.store'), $data + ['confirm_admin' => 1, 'current_password' => 'password'])->assertSessionHasNoErrors();
        $new = User::where('username', 'tu-baru')->firstOrFail();
        $this->assertDatabaseHas('activity_logs', ['actor_id' => $actor->id, 'subject_id' => $new->id, 'action' => 'user.admin_created']);
        $new->update(['must_change_password' => false]);
        $this->assertSame(0, Artisan::call('user:reset-admin', ['username' => 'tu-baru']));
        $password = trim(substr(Artisan::output(), strlen('Kata sandi sementara: ')));
        $this->assertTrue(Hash::check($password, $new->fresh()->password));
        $this->assertTrue($new->fresh()->must_change_password);
        $student = User::factory()->create();
        $this->artisan('user:reset-admin', ['username' => $student->username])->assertFailed();
        $this->actingAs($student)->post(route('users.store'), $data)->assertForbidden();
    }

    public function test_deleted_tab_restores_the_same_school_identity(): void
    {
        $student = User::factory()->create(['username' => '100']);
        $student->studentProfile()->create(['nis' => '100']);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->delete(route('users.destroy', $student))->assertRedirect();
        Livewire::test(UserTable::class)->set('role', 'deleted')->assertSee($student->name)->assertSee('Pulihkan');
        $this->post(route('users.restore', $student->id))->assertRedirect();
        $this->assertSame('100', $student->fresh()->username);
        $this->assertSame('100', $student->fresh()->studentProfile->nis);
        $this->assertFalse($student->fresh()->trashed());
        $this->assertDatabaseHas('activity_logs', ['action' => 'user.restored', 'subject_id' => $student->id]);
    }

    public function test_admin_can_open_modules_manage_accounts_and_filter_users(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['admin.dashboard', 'users.index', 'users.create', 'types.index', 'types.create', 'requests.index', 'requests.create', 'archive', 'incoming.index', 'outgoing.index', 'reports', 'activity', 'settings'] as $name) {
            $this->get(route($name))->assertOk();
        }
        $this->post(route('users.store'), ['role' => 'siswa', 'name' => 'Ayu', 'username' => '100', 'nis' => '100', 'class_name' => 'VIII B'])->assertSessionHasNoErrors();
        $user = User::where('username', '100')->firstOrFail();
        $this->get(route('users.edit', $user))->assertOk()->assertSee('VIII B');
        Livewire::test(UserTable::class)->set('className', 'VIII B')->assertSee('Ayu')->set('search', 'zzz')->assertDontSee('Ayu');
        $this->post(route('users.reset', $user))->assertSessionHas('credentials');
        $this->assertTrue($user->fresh()->must_change_password);
        $this->post(route('users.toggle', $user))->assertRedirect();
        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_school_ids_default_to_usernames_and_temporary_passwords_are_readable(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['siswa' => 'nis', 'guru' => 'nip'] as $role => $field) {
            $identity = $role === 'siswa' ? '00123' : '00987';
            $this->post(route('users.store'), ['role' => $role, 'name' => 'Contoh', $field => $identity])->assertSessionHasNoErrors();
            $user = User::where('username', $identity)->firstOrFail();
            $pattern = '/^(?=.*[A-Za-z])(?=.*[2-9])[A-HJ-NP-Za-km-z2-9]{10}$/';
            $initial = decrypt(session('credentials'))[1];
            $this->assertMatchesRegularExpression($pattern, $initial);
            $this->assertTrue(Hash::check($initial, $user->password));
            $this->post(route('users.reset', $user))->assertRedirect();
            $temporary = decrypt(session('credentials'))[1];
            $this->assertMatchesRegularExpression($pattern, $temporary);
            $this->assertTrue(Hash::check($temporary, $user->fresh()->password));
        }
        $this->post(route('users.store'), ['role' => 'guru', 'username' => 'manual', 'name' => 'Guru', 'nip' => '00234'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['username' => 'manual']);
        [$login, $password] = decrypt(session('credentials'));
        $this->assertSame('manual', $login);
        $this->assertFalse(str_contains(serialize(session()->all()), $password));
        $html = $this->get(route('users.index'))->assertOk()->getContent();
        $this->assertTrue(str_contains($html, 'value="manual"'));
        $this->assertTrue(str_contains($html, 'value="'.$password.'"'));
        $this->get(route('users.index'))->assertDontSee('id="credentials"', false);
    }

    public function test_admin_can_build_a_type_and_file_on_behalf_of_a_teacher(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create(['role' => 'guru']);
        $this->actingAs($admin);
        Livewire::test(FieldBuilder::class, ['fields' => []])->call('add')->set('fields.0.label', 'Tanggal')->call('add')->call('move', 0, 1)->assertSet('fields.1.label', 'Tanggal')->call('remove', 0)->assertCount('fields', 1);
        $this->post(route('types.store'), ['name' => 'Surat Tugas', 'code' => 'ST', 'target_role' => 'guru', 'sort_order' => 1, 'is_active' => 1, 'template' => 'Untuk {{nama}}',
            'fields_schema' => [['label' => 'Tanggal tugas', 'key' => 'tanggal', 'type' => 'date', 'required' => 1]]])->assertSessionHasNoErrors();
        $type = LetterType::firstOrFail();
        $this->get(route('types.edit', $type))->assertOk()->assertSee('Dewi Contoh');
        $this->get(route('requests.create', ['user_id' => $teacher->id, 'letter_type_id' => $type->id]))->assertOk()->assertSee('Tanggal tugas');
        $this->post(route('requests.store'), ['user_id' => $teacher->id, 'letter_type_id' => $type->id, 'data' => ['tanggal' => '2026-12-11']])->assertSessionHasNoErrors();
        $letter = $teacher->requests()->firstOrFail();
        $this->assertEquals($admin->id, $letter->created_by);
        $this->get(route('requests.show', $letter))->assertOk()->assertSee($teacher->name);
        $this->get(route('reports.csv'))->assertDownload('rekap-surat.csv');
    }

    public function test_agenda_identity_survives_date_edits_and_cancellation_preserves_records_and_files(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        foreach (['incoming' => IncomingLetter::class, 'outgoing' => OutgoingLetter::class] as $prefix => $class) {
            $data = ['letter_number' => '123', 'letter_date' => '2026-12-11', 'subject' => 'Surat',
                'sender' => 'Sekolah', 'received_date' => '2026-12-11', 'destination' => 'Sekolah'];
            $this->post(route($prefix.'.store'), $data + ['scan' => UploadedFile::fake()->image('scan.jpg')])->assertSessionHasNoErrors();
            $letter = $class::firstOrFail();
            $data['received_date'] = '2027-01-01';
            $this->put(route($prefix.'.update', $letter), $data)->assertSessionHasNoErrors();
            if ($prefix === 'incoming') {
                $this->assertEquals([2026, 1], [$letter->fresh()->year, $letter->fresh()->agenda_number]);
            }
            $this->delete(route($prefix.'.destroy', $letter))->assertRedirect();
            $this->delete(route($prefix.'.destroy', $letter))->assertRedirect();
            $this->assertTrue((bool) $letter->fresh()->is_cancelled);
            $this->put(route($prefix.'.update', $letter), $data)->assertStatus(409);
            $this->get(route($prefix.'.download', $letter))->assertDownload();
            $this->get(route($prefix.'.index'))->assertSee('Dibatalkan');
            foreach (['created', 'updated', 'cancelled'] as $action) {
                $this->assertEquals(1, ActivityLog::where(['subject_id' => $letter->id, 'subject_type' => $class, 'actor_id' => $admin->id, 'action' => 'register.'.$action])->count());
            }
        }
    }

    public function test_register_numbers_and_downloads_are_scoped_to_admin(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = ['letter_number' => 'MS-1', 'subject' => 'Undangan', 'sender' => 'Sekolah', 'letter_date' => '2026-12-11', 'received_date' => '2026-12-11'];
        foreach (['2026-12-11', '2026-12-12', '2027-01-01'] as $date) {
            $this->post(route('incoming.store'), array_merge($data, ['received_date' => $date]))->assertSessionHasNoErrors();
        }
        $this->assertEquals([1, 2, 1], IncomingLetter::orderBy('id')->pluck('agenda_number')->all());
        $this->get(route('incoming.edit', IncomingLetter::first()))->assertOk();
        $this->actingAs(User::factory()->create())->get(route('incoming.index'))->assertForbidden();
    }
}
