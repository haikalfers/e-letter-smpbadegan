<?php
namespace App\Services;

use App\Models\NumberSequence;
use Illuminate\Support\Facades\DB;

class SequenceService
{
    public function next(string $scope,int $year): int
    {
        throw_unless(DB::transactionLevel()>0, \LogicException::class);
        $key=compact('scope','year');
        NumberSequence::query()->insertOrIgnore($key+['last_number'=>0,'created_at'=>now(),'updated_at'=>now()]);
        $row=NumberSequence::where($key)->lockForUpdate()->firstOrFail();
        $row->increment('last_number');
        return (int)$row->last_number;
    }
}
