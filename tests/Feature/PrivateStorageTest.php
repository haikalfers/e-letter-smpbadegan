<?php

namespace Tests\Feature;

use App\Models\IncomingLetter;
use App\Models\User;
use App\Services\Letterhead;
use App\Services\PrivateFiles;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class PrivateStorageTest extends TestCase
{
    use RefreshDatabase;

    private function scan(): array
    {
        return ['letter_number' => 'test', 'letter_date' => '2026-12-12', 'received_date' => '2026-12-12',
            'subject' => 'Contoh', 'sender' => 'TU', 'scan' => UploadedFile::fake()->image('scan.png')];
    }

    public function test_missing_register_file_returns_not_found_to_admin(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('incoming.store'), $this->scan())->assertSessionHasNoErrors();
        $record = IncomingLetter::firstOrFail();
        $disk->delete($record->file_path);
        $this->get(route('incoming.download', $record))->assertNotFound();
    }

    public function test_replacement_reverts_files_and_row_on_outer_rollback(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('incoming.store'), $this->scan())->assertSessionHasNoErrors();
        $record = IncomingLetter::firstOrFail();
        DB::beginTransaction();
        try {
            $this->put(route('incoming.update', $record), $this->scan())->assertSessionHasNoErrors();
            $new = $record->fresh()->file_path;
            $this->assertNotSame($record->file_path, $new);
            $disk->assertExists([$record->file_path, $new]);
        } finally {
            DB::rollBack();
        }
        $this->assertSame($record->file_path, $record->fresh()->file_path);
        $disk->assertExists($record->file_path);
        $disk->assertMissing($new);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'register.updated']);
    }

    public function test_partial_failed_upload_is_cleaned_without_saving_register(): void
    {
        $disk = Storage::fake('local');
        $adapter = Mockery::mock(FilesystemAdapter::class);
        $adapter->shouldReceive('putFileAs')->once()->andReturnUsing(function ($folder, $file, $name) use ($disk) {
            $disk->put($folder.'/'.$name, 'partial');

            return false;
        });
        $adapter->shouldReceive('delete')->once()->andReturnUsing(fn ($path) => $disk->delete($path));
        Storage::set('local', $adapter);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('incoming.store'), $this->scan())->assertServerError();
        $this->assertSame([], $disk->allFiles());
        $this->assertDatabaseCount('incoming_letters', 0);
    }

    public function test_cleanup_failure_is_observable_without_logging_private_paths(): void
    {
        $adapter = Mockery::mock(FilesystemAdapter::class);
        $paths = ['attachments/synthetic-one', 'issued/synthetic-two'];
        $adapter->shouldReceive('delete')->once()->with($paths[0])->andReturnFalse();
        $adapter->shouldReceive('delete')->once()->with($paths[1])->andThrow(new \RuntimeException('sensitive provider detail'));
        Storage::set('local', $adapter);
        foreach ($paths as $path) {
            Log::shouldReceive('warning')->once()->with('Penghapusan berkas privat gagal.', ['path_sha256' => hash('sha256', $path)]);
        }
        PrivateFiles::discard($paths);
    }

    public function test_missing_historical_letterhead_reports_conflict(): void
    {
        Storage::fake('local');
        try {
            Letterhead::resolve('<img src="letterhead:letterheads/historical.jpg">');
            $this->fail('Expected an unavailable historical letterhead');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
    }
}
