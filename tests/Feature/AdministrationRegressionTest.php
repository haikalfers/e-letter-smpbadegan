<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Livewire\RequestTable;
use App\Livewire\UserTable;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use App\Services\RequestWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AdministrationRegressionTest extends TestCase
{
    use RefreshDatabase;

    private function submit(User $owner, string $code = 'A'): LetterRequest
    {
        $type = LetterType::firstOrCreate(['slug' => $code], ['name' => $code, 'code' => $code, 'template' => '{{nama}}', 'fields_schema' => [], 'target_role' => 'siswa']);

        return app(RequestWorkflowService::class)->submit($owner, $owner, $type, [], static fn () => null);
    }

    public function test_user_table_displays_only_the_applicable_empty_message(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $category = 'Tidak ada akun dalam kategori ini.';
        $filtered = 'Tidak ada akun yang sesuai. Coba reset filter.';

        Livewire::test(UserTable::class)
            ->assertSee($category)->assertDontSee($filtered)->assertDontSee('@else')
            ->set('search', 'absent')
            ->assertSee($filtered)->assertDontSee($category)->assertDontSee('@else');
    }

    public function test_deleted_identity_conflicts_offer_restore_only_for_deleted_users(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['siswa' => ['nis' => '101', 'nisn' => '301'], 'guru' => ['nip' => '201']] as $role => $fields) {
            $user = User::factory()->create(['role' => $role]);
            $profile = $role === 'siswa' ? $user->studentProfile() : $user->teacherProfile();
            $profile->create($fields);
            $data = ['role' => $role, 'username' => $user->username, 'name' => 'Contoh', 'email' => $user->email] + $fields;
            $this->post(route('users.store'), $data)->assertSessionHasErrors('username');
            $this->assertStringNotContainsString('Pulihkan', session('errors')->first('username'));
            $user->delete();
            $this->post(route('users.store'), $data)->assertSessionHasErrors(['username', 'email', ...array_keys($fields)]);
            foreach (['username', 'email', ...array_keys($fields)] as $key) {
                $this->assertStringContainsString('tab Dihapus', session('errors')->first($key));
            }
        }
    }

    public function test_cancellation_is_limited_to_pending_requests_and_rejection_needs_a_reason(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        foreach (['diproses', 'perlu_revisi', 'ditolak', 'selesai', 'dibatalkan'] as $state) {
            $letter = $this->submit($owner);
            $this->actingAs($admin)->post(route('requests.process', $letter), ['status' => 'ditolak'])->assertSessionHasErrors('note');
            $this->assertSame(RequestStatus::Diajukan, $letter->fresh()->status);
            $action = match ($state) {
                'dibatalkan' => $this->actingAs($owner)->post(route('requests.cancel', $letter)),
                'selesai' => $this->post(route('letters.issue', $letter), ['confirmed' => true]),
                default => $this->post(route('requests.process', $letter), ['status' => $state, 'note' => 'Catatan']),
            };
            $action->assertSessionHasNoErrors();
            $this->actingAs($owner)->post(route('requests.cancel', $letter))->assertForbidden();
            $this->assertSame($state, $letter->fresh()->status->value);
            $this->assertSame(2, $letter->logs()->count());
        }
    }

    public function test_filters_archive_and_report_use_the_correct_dates_and_groups(): void
    {
        Storage::fake('local');
        $this->travelTo(now()->setDate(2030, 1, 1)->startOfDay());
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $first = User::factory()->create(['name' => 'Pemohon Satu']);
        $second = User::factory()->create(['name' => 'Pemohon Dua']);
        $a = $this->submit($first);
        $b = $this->submit($second);
        $pending = $this->submit($first, 'B');
        $this->travel(1)->day();
        $this->post(route('letters.issue', $a), ['confirmed' => true])->assertSessionHasNoErrors();
        $this->travel(1)->day();
        $this->post(route('letters.issue', $b), ['confirmed' => true])->assertSessionHasNoErrors();
        $this->submit($first);
        Livewire::test(RequestTable::class)->set('status', 'selesai')->assertDontSee($pending->ticket_code)
            ->set('requester', 'Satu')->assertSee($a->ticket_code)->assertDontSee($b->ticket_code)
            ->set('from', '2030-01-02')->assertDontSee($a->ticket_code);
        $this->get(route('archive'))->assertSee($a->ticket_code)->assertSee($b->ticket_code)->assertDontSee($pending->ticket_code);
        Livewire::test(RequestTable::class, ['archive' => true])->set('from', '2030-01-02')->set('until', '2030-01-02')
            ->assertSee($a->ticket_code)->assertDontSee($b->ticket_code)
            ->set('search', $a->fresh()->letter_number)->assertSee($a->ticket_code)
            ->set('type', (string) $pending->letter_type_id)->assertDontSee($a->ticket_code);
        $rows = $this->get(route('reports', ['from' => '2030-01-01', 'until' => '2030-01-01']))->assertOk()->viewData('rows');
        $this->assertSame(2, $rows->total());
        $this->assertSame(2, (int) $rows->firstWhere('status', 'selesai')->total);
        $this->assertSame('B', $rows->firstWhere('status', 'diajukan')->type_name);
    }
}
