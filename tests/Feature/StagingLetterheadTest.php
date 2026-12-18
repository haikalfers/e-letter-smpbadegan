<?php

namespace Tests\Feature;

use App\Models\SchoolSetting;
use Database\Seeders\StagingLetterheadSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class StagingLetterheadTest extends TestCase
{
    use RefreshDatabase;

    public function test_installation_retains_the_previous_version_and_the_original_png(): void
    {
        $disk = Storage::fake('local');
        $previous = 'letterheads/previous.jpg';
        $disk->put($previous, 'historical-image');
        SchoolSetting::create(['key' => 'letterhead_path', 'value' => $previous]);

        $this->seed(StagingLetterheadSeeder::class);
        $this->seed(StagingLetterheadSeeder::class);

        $path = SchoolSetting::where('key', 'letterhead_path')->sole()->value;
        $this->assertSame(file_get_contents(resource_path('staging-letterhead.png')), $disk->get($path));
        $this->assertSame('historical-image', $disk->get($previous));
        $this->assertCount(2, $disk->files('letterheads'));
        $this->assertDatabaseCount('activity_logs', 1);
    }

    public function test_production_rejects_the_staging_asset(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->expectException(RuntimeException::class);
        (new StagingLetterheadSeeder)->run();
    }
}
