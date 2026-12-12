<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PrivateFiles
{
    public static function store(UploadedFile $file, string $folder): string
    {
        $path = $file->hashName($folder);
        try {
            throw_unless($file->storeAs($folder, basename($path), 'local'), RuntimeException::class, 'Berkas gagal disimpan.');
        } catch (Throwable $exception) {
            self::discard([$path]);
            throw $exception;
        }

        return $path;
    }

    public static function download(?string $path, ?string $name = null, array $headers = []): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($path && $disk->fileExists($path), 404, 'Berkas tidak tersedia.');

        return $disk->download($path, $name, $headers + ['X-Content-Type-Options' => 'nosniff']);
    }

    /**
     * @param  array<int, string|null>  $new
     * @param  array<int, string|null>  $old
     */
    public static function afterSave(array $new, array $old = []): void
    {
        DB::afterRollBack(fn () => self::discard($new));
        DB::afterCommit(fn () => self::discard($old));
    }

    /** @param array<int, string|null> $paths */
    public static function discard(array $paths): void
    {
        foreach (array_filter($paths) as $path) {
            try {
                if (Storage::disk('local')->delete($path)) {
                    continue;
                }
            } catch (Throwable) {
                // Adapter exceptions may include private paths or provider credentials.
            }
            Log::warning('Penghapusan berkas privat gagal.', ['path_sha256' => hash('sha256', $path)]);
        }
    }
}
