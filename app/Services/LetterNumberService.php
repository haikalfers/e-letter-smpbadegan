<?php

namespace App\Services;

use App\Models\LetterType;
use Carbon\CarbonInterface;

class LetterNumberService
{
    public function allocate(LetterType $type, array $settings, CarbonInterface $date): array
    {
        $sequence = app(SequenceService::class)->next('global', $date->year);
        $months = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        $number = strtr($settings['number_format'] ?? config('school.number_format'), [
            '{kode}' => $type->code, '{urut}' => str_pad((string) $sequence, 3, '0', STR_PAD_LEFT), '{kode_sekolah}' => $settings['school_code'] ?? '',
            '{bulan_romawi}' => $months[$date->month - 1], '{tahun}' => (string) $date->year,
        ]);

        return [$number, $sequence];
    }
}
