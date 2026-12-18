<?php

namespace Database\Seeders;

use App\Models\SchoolSetting;
use App\Services\Audit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class StagingLetterheadSeeder extends Seeder
{
    public function run(): void
    {
        throw_unless(app()->environment('local', 'staging', 'testing'), RuntimeException::class, 'Kop demonstrasi hanya untuk lingkungan uji.');

        $image = File::get(resource_path('staging-letterhead.png'));
        $path = 'letterheads/'.hash('sha256', $image).'.png';
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            throw_unless($disk->put($path, $image), RuntimeException::class, 'Kop gagal disimpan.');
        }

        DB::transaction(function () use ($path): void {
            $setting = SchoolSetting::updateOrCreate(['key' => 'letterhead_path'], ['value' => $path]);
            if ($setting->wasRecentlyCreated || $setting->wasChanged('value')) {
                Audit::record('settings.updated', null, ['keys' => ['letterhead_path']]);
            }
        });
    }
}
