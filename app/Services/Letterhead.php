<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class Letterhead
{
    public static function store(UploadedFile $file): string
    {
        $image = imagecreatefromstring($file->getContent());
        throw_unless($image, RuntimeException::class, 'Gambar kop tidak dapat dibaca.');
        $width = min(1400, imagesx($image));
        $height = max(1, (int) round(imagesy($image) * $width / imagesx($image)));
        $canvas = imagecreatetruecolor($width, $height);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        $stream = fopen('php://temp', 'w+b');
        try {
            throw_unless(imagejpeg($canvas, $stream, 80), RuntimeException::class);
            rewind($stream);
            $path = 'letterheads/'.Str::uuid().'.jpg';
            throw_unless(Storage::disk('local')->put($path, $stream), RuntimeException::class);
            return $path;
        } finally {
            fclose($stream);
        }
    }

    public static function resolve(string $snapshot): string
    {
        return preg_replace_callback('~src="letterhead:(letterheads/[a-zA-Z0-9_-]+\.(?:jpe?g|png))"~i', function ($match) {
            $disk = Storage::disk('local');
            $data = $disk->get($match[1]);
            throw_if($data === null, RuntimeException::class, 'Versi kop surat tidak ditemukan.');
            return 'src="data:'.$disk->mimeType($match[1]).';base64,'.base64_encode($data).'"';
        }, $snapshot);
    }
}
