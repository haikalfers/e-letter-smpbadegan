<?php

namespace App\Services;

use App\Models\NumberSequence;
use Illuminate\Support\Facades\DB;

class SequenceService
{
    public function next(string $scope, int $year): int
    {
        $row = $this->lock($scope, $year);
        $row->increment('last_number');

        return (int) $row->last_number;
    }

    public function lock(string $scope, int $year): NumberSequence
    {
        throw_unless(DB::transactionLevel() > 0, \LogicException::class);
        $key = compact('scope', 'year');
        // Upserting the register while another writer creates the annual row can deadlock on MySQL.
        if ($scope !== 'letter_number_register') {
            NumberSequence::upsert([$key + ['last_number' => 0]], ['scope', 'year'], ['scope']);
        }

        return NumberSequence::where($key)->lockForUpdate()->firstOrFail();
    }
}
