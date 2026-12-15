<?php

namespace App\Services;

use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\SchoolSetting;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Log;

class LetterRenderService
{
    public const PLACEHOLDERS = ['nama', 'username', 'nis', 'nisn', 'nip', 'kelas', 'jabatan', 'nomor_surat', 'tanggal_surat', 'kota', 'nama_kepsek', 'nip_kepsek', 'jabatan_kepsek'];

    public function body(string $template, array $values, array $fields = []): string
    {
        foreach ($fields as $field) {
            $key = $field['key'];
            $value = $values[$key] ?? null;
            if ($field['type'] === 'date' && is_string($value) && Carbon::canBeCreatedFromFormat($value, 'Y-m-d')) {
                $values[$key] = Carbon::createFromFormat('Y-m-d', $value)->locale('id')->translatedFormat('j F Y');
            }
        }
        $escaped = strtr(e($template), [
            '[b]' => '<b>', '[/b]' => '</b>', '[i]' => '<i>', '[/i]' => '</i>',
            '[u]' => '<u>', '[/u]' => '</u>', '[tengah]' => '<div style="text-align:center">', '[/tengah]' => '</div>',
        ]);
        $body = preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', function ($match) use ($values) {
            $key = $match[1];
            if (! array_key_exists($key, $values)) {
                Log::notice('Unknown letter placeholder', ['key' => $key]);
            }

            return e($values[$key] ?? '');
        }, $escaped);

        return nl2br($body, false);
    }

    public function settings(): array
    {
        return SchoolSetting::pluck('value', 'key')->all();
    }

    public function snapshot(LetterRequest $letter, string $number, CarbonInterface $date, array $settings): string
    {
        $owner = $letter->user;
        $values = ['nama' => $owner->name, 'username' => $owner->username, 'nis' => $owner->studentProfile?->nis,
            'nisn' => $owner->studentProfile?->nisn, 'kelas' => $owner->studentProfile?->class_name, 'nip' => $owner->teacherProfile?->nip,
            'jabatan' => $owner->teacherProfile?->position, 'nomor_surat' => $number, 'tanggal_surat' => $date->locale('id')->translatedFormat('j F Y'),
            'kota' => $settings['city'] ?? '', 'nama_kepsek' => $settings['principal_name'] ?? '', 'nip_kepsek' => $settings['principal_nip'] ?? '', 'jabatan_kepsek' => $settings['principal_title'] ?? ''];
        $body = $this->body($letter->letterType->template, $values + $letter->form_data, $letter->submitted_fields ?? $letter->letterType->fields_schema);

        return $this->document($body, $values, $settings);
    }

    private function document(string $body, array $values, array $settings): string
    {
        $letterhead = empty($settings['letterhead_path']) ? null : 'letterhead:'.$settings['letterhead_path'];

        return view('letters.snapshot', compact('body', 'values', 'settings', 'letterhead'))->render();
    }

    public function sample(LetterType $type): string
    {
        $values = ['nama' => 'Dewi Contoh', 'username' => '10001', 'nis' => '10001', 'nisn' => '0012345678', 'kelas' => 'VII A', 'nip' => '20001', 'jabatan' => 'Guru', 'nomor_surat' => 'CONTOH/001', 'tanggal_surat' => now()->locale('id')->translatedFormat('j F Y'), 'kota' => 'Ponorogo', 'nama_kepsek' => 'Nama Kepala Sekolah', 'nip_kepsek' => '000000', 'jabatan_kepsek' => 'Kepala Sekolah'];
        foreach ($type->fields_schema as $field) {
            $values[$field['key']] = match ($field['type']) {
                'date' => now()->toDateString(),'number' => '1','select' => $field['options'][0] ?? '',default => 'Contoh '.$field['label']
            };
        }

        $settings = $this->settings();
        foreach (['kota' => 'city', 'nama_kepsek' => 'principal_name', 'nip_kepsek' => 'principal_nip', 'jabatan_kepsek' => 'principal_title'] as $key => $setting) {
            $values[$key] = $settings[$setting] ?? $values[$key];
        }

        return Letterhead::resolve($this->document($this->body($type->template, $values, $type->fields_schema), $values, $settings));
    }
}
