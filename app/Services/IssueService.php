<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Models\LetterRequest;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class IssueService
{
    public function __construct(private LetterRenderService $render, private LetterNumberService $numbers, private RequestWorkflowService $workflow) {}

    private function writePdf(string $snapshot, string $path): void
    {
        $snapshot = Letterhead::resolve($snapshot);
        $pdf = Pdf::loadView('letters.pdf', compact('snapshot'))->setPaper('a4')->setOption('isRemoteEnabled', false);
        throw_unless(Storage::disk('local')->put($path, $pdf->output()), \RuntimeException::class, 'PDF gagal disimpan.');
    }

    public function issue(LetterRequest $letter, User $actor): void
    {
        $path = 'issued/'.Str::uuid().'.pdf';
        try {
            $this->workflow->transition($letter, RequestStatus::Selesai, $actor, null, function ($locked) use ($actor, $path) {
                $settings = $this->render->settings();
                $date = now();
                [$number,$sequence] = $this->numbers->allocate($locked->letterType->code, $settings, $date);
                $snapshot = $this->render->snapshot($locked, $number, $date, $settings);
                $this->writePdf($snapshot, $path);
                $locked->fill(['letter_number' => $number, 'letter_sequence' => $sequence, 'issued_at' => $date, 'issued_by' => $actor->id, 'rendered_content' => $snapshot, 'pdf_path' => $path]);
                Audit::record('letter.issued', $locked, ['number' => $number]);
            });
        } catch (Throwable $e) {
            PrivateFiles::discard([$path]);
            throw $e;
        }
        PrivateFiles::afterSave([$path]);
    }

    public function reissue(LetterRequest $letter): void
    {
        $path = 'issued/'.Str::uuid().'.pdf';
        try {
            $old = DB::transaction(function () use ($letter, $path) {
                $locked = LetterRequest::lockForUpdate()->findOrFail($letter->id);
                abort_unless($locked->status === RequestStatus::Selesai, 409);
                $this->writePdf($locked->rendered_content, $path);
                $old = $locked->pdf_path;
                $locked->update(['pdf_path' => $path]);
                Audit::record('letter.reissued', $locked, ['number' => $locked->letter_number]);

                return $old;
            });
        } catch (Throwable $e) {
            PrivateFiles::discard([$path]);
            throw $e;
        }
        PrivateFiles::afterSave([$path], [$old]);
    }
}
