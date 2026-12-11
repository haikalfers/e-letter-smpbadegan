<?php

namespace App\Services;

use App\Models\LetterRequest;
use App\Models\OutgoingLetter;
use Carbon\CarbonInterface;
use Illuminate\Validation\ValidationException;

class LetterNumberService
{
    public function lockRegister(): void
    {
        // Manual numbers can refer to any year. Serialize both writers before checking availability.
        app(SequenceService::class)->lock('letter_number_register', 0);
    }

    private function occupied(string $number, ?int $exceptOutgoing = null): bool
    {
        return LetterRequest::where('letter_number', $number)->sharedLock()->first(['id']) !== null
            || OutgoingLetter::where('letter_number', $number)
                ->when($exceptOutgoing, fn ($query) => $query->where('id', '!=', $exceptOutgoing))
                ->sharedLock()->first(['id']) !== null;
    }

    public function checkManual(string $number, ?int $exceptOutgoing): void
    {
        if ($this->occupied($number, $exceptOutgoing)) {
            throw ValidationException::withMessages(['letter_number' => 'Nomor surat sudah digunakan.']);
        }
    }

    public function allocate(string $code, array $settings, CarbonInterface $date): array
    {
        $this->lockRegister();
        $months = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        do {
            $sequence = app(SequenceService::class)->next('global', $date->year);
            $number = strtr($settings['number_format'] ?? config('school.number_format'), [
                '{kode}' => $code, '{urut}' => str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
                '{kode_sekolah}' => $settings['school_code'] ?? '', '{bulan_romawi}' => $months[$date->month - 1],
                '{tahun}' => (string) $date->year,
            ]);
        } while ($this->occupied($number));

        return [$number, $sequence];
    }
}
