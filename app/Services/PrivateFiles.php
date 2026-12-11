<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PrivateFiles
{
    public static function store(UploadedFile $file, string $folder): string
    {
        $path = $file->store($folder, 'local');
        throw_unless($path, \RuntimeException::class, 'Berkas gagal disimpan.');

        return $path;
    }

    public static function discard(array $paths): void
    {
        foreach (array_filter($paths) as $path) {
            Storage::disk('local')->delete($path);
        }
    }
}
