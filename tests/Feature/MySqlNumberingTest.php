<?php

namespace Tests\Feature;

use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\NumberSequence;
use App\Models\OutgoingLetter;
use App\Models\User;
use App\Services\RequestWorkflowService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class MySqlNumberingTest extends TestCase
{
    /** Run only against an empty, migrated, disposable local MySQL database. */
    public function test_concurrent_numbering_and_rollback(): void
    {
        if (getenv('ESURAT_MYSQL_TEST') !== '1' || config('database.default') !== 'mysql') {
            $this->markTestSkipped('Requires an isolated MySQL instance.');
        }
        $this->assertSame('127.0.0.1', config('database.connections.mysql.host'));
        $this->assertSame('esurat_numbering_test', config('database.connections.mysql.database'));
        $run = getenv('NUMBER_RUN') ?: bin2hex(random_bytes(8));
        $this->assertMatchesRegularExpression('/^[a-f0-9]{16}$/', $run);
        config(['filesystems.disks.local.root' => storage_path('framework/testing/'.$run)]);
        Storage::forgetDisk('local');
        $this->travelTo(now()->setDate(2031, 1, 1)->startOfDay());
        if ($job = getenv('NUMBER_JOB')) {
            $this->runWriter($job);

            return;
        }
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('number_sequences', 1);
        $this->assertDatabaseHas('number_sequences', ['scope' => 'letter_number_register', 'year' => 0]);
        $admins = User::factory()->count(2)->create(['role' => 'admin']);
        $student = User::factory()->create();
        $type = LetterType::create(['name' => 'Test', 'slug' => 'test', 'code' => 'SA', 'template' => '{{nama}}', 'target_role' => 'siswa', 'fields_schema' => []]);
        $letters = [];
        for ($i = 0; $i < 4; $i++) {
            $letters[] = app(RequestWorkflowService::class)->submit($student, $student, $type, [], static fn () => null);
        }
        $this->race($run, $admins->modelKeys(), ['issue-'.$letters[0]->id, 'issue-'.$letters[1]->id]);
        $this->assertSame([1, 2], LetterRequest::whereNotNull('letter_sequence')->orderBy('letter_sequence')->pluck('letter_sequence')->all());
        $this->race($run, $admins->modelKeys(), ['issue-'.$letters[2]->id, 'automatic']);
        $this->race($run, $admins->modelKeys(), ['manual', 'manual']);
        $numbers = LetterRequest::whereNotNull('letter_number')->pluck('letter_number')->concat(OutgoingLetter::pluck('letter_number'));
        $this->assertCount(5, $numbers);
        $this->assertCount(5, $numbers->unique());
        $this->assertSame(3, LetterRequest::where('status', 'selesai')->count());
        $this->assertSame(1, OutgoingLetter::where('letter_number', 'MANUAL')->count());
        $this->assertSame(4, NumberSequence::where(['scope' => 'global', 'year' => 2031])->value('last_number'));

        DB::table('school_settings')->insert(['key' => 'letterhead_path', 'value' => 'letterheads/missing.jpg']);
        $this->actingAs($admins->first())->post(route('letters.issue', $letters[3]), ['confirmed' => true])->assertStatus(409);
        $this->assertSame(4, NumberSequence::where(['scope' => 'global', 'year' => 2031])->value('last_number'));
        $this->assertNull($letters[3]->fresh()->letter_number);
        $this->assertSame(1, $letters[3]->logs()->count());
        $this->assertDatabaseMissing('activity_logs', ['action' => 'letter.issued', 'subject_id' => $letters[3]->id]);
        $this->assertCount(3, Storage::disk('local')->files('issued'));
    }

    private function race(string $run, array $admins, array $jobs): void
    {
        $barrier = storage_path('framework/testing/'.bin2hex(random_bytes(8)));
        mkdir($barrier, 0700, true);
        $writers = [];
        foreach ($jobs as $index => $job) {
            $writer = new Process([PHP_BINARY, 'vendor/bin/phpunit', '--do-not-cache-result', __FILE__], base_path(), [
                'NUMBER_RUN' => $run, 'NUMBER_JOB' => $job, 'NUMBER_ADMIN' => (string) $admins[$index], 'NUMBER_BARRIER' => $barrier,
            ]);
            $writer->start();
            $writers[] = $writer;
        }
        foreach ($writers as $writer) {
            $this->assertSame(0, $writer->wait(), $writer->getOutput().$writer->getErrorOutput());
        }
        $this->assertCount(2, glob($barrier.'/*.ready'));
    }

    private function runWriter(string $job): void
    {
        $admin = User::findOrFail(getenv('NUMBER_ADMIN'));
        $this->actingAs($admin);
        DB::connection()->beforeExecuting(function (string $sql, array $bindings) use ($admin): void {
            if (! str_contains($sql, 'number_sequences') || ! in_array('letter_number_register', $bindings, true)) {
                return;
            }
            $barrier = getenv('NUMBER_BARRIER');
            touch($barrier.'/'.$admin->id.'.ready');
            $deadline = microtime(true) + 10;
            while (count(glob($barrier.'/*.ready')) < 2) {
                if (microtime(true) > $deadline) {
                    $this->fail('Second writer did not reach the register lock.');
                }
                usleep(10000);
            }
        });
        if (str_starts_with($job, 'issue-')) {
            $this->post(route('letters.issue', substr($job, 6)), ['confirmed' => true])->assertRedirect()->assertSessionHasNoErrors();

            return;
        }
        $data = ['letter_date' => '2031-01-01', 'destination' => 'TU', 'subject' => 'Test'];
        $input = $job === 'automatic' ? ['automatic_number' => true, 'classification_code' => 'SA'] : ['letter_number' => 'MANUAL'];
        $response = $this->post(route('outgoing.store'), $data + $input)->assertRedirect();
        if ($job === 'manual' && session()->has('errors')) {
            $response->assertSessionHasErrors('letter_number');
        } else {
            $response->assertSessionHasNoErrors();
        }
    }
}
