<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequestWorkflowService
{
    private const NEXT = [
        'diajukan' => ['diproses', 'perlu_revisi', 'ditolak', 'dibatalkan', 'selesai'],
        'diproses' => ['selesai', 'perlu_revisi', 'ditolak'],
        'perlu_revisi' => ['diajukan', 'dibatalkan'],
    ];

    public function submit(User $actor, User $owner, LetterType $type, array $data, Closure $attachments): LetterRequest
    {
        return DB::transaction(function () use ($actor, $owner, $type, $data, $attachments) {
            $currentType = LetterType::sharedLock()->findOrFail($type->id);
            $currentOwner = User::sharedLock()->findOrFail($owner->id);
            abort_unless($currentOwner->is_active && in_array($currentType->target_role, ['semua', $currentOwner->role->value], true), 403);
            if (! $currentType->is_active || RequestFields::fields($currentType) !== RequestFields::fields($type)) {
                throw ValidationException::withMessages(['letter_type_id' => 'Formulir berubah. Pilih kembali jenis surat.']);
            }
            $year = now()->year;
            $number = app(SequenceService::class)->next('ticket', $year);
            $letter = LetterRequest::create([
                'ticket_code' => sprintf('REQ-%d-%05d', $year, $number), 'user_id' => $owner->id, 'created_by' => $actor->id,
                'submitted_fields' => RequestFields::fields($type), 'letter_type_id' => $type->id, 'form_data' => $data, 'submitted_at' => now(), 'status' => RequestStatus::Diajukan,
            ]);
            $attachments($letter);
            $this->log($letter, null, $actor, null);

            return $letter;
        });
    }

    public function transition(LetterRequest $letter, RequestStatus $to, User $actor, ?string $note = null, ?Closure $mutate = null): LetterRequest
    {
        return DB::transaction(function () use ($letter, $to, $actor, $note, $mutate) {
            $locked = LetterRequest::lockForUpdate()->findOrFail($letter->id);
            $from = $locked->status;
            if (! in_array($to->value, self::NEXT[$from->value] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Status telah berubah atau tindakan tidak tersedia.']);
            }
            if (in_array($to, [RequestStatus::Ditolak, RequestStatus::PerluRevisi], true) && blank($note)) {
                throw ValidationException::withMessages(['note' => 'Tuliskan alasan atau catatan revisi.']);
            }
            if ($mutate) {
                $mutate($locked);
            }
            if ($to === RequestStatus::Selesai && (! $locked->pdf_path || ! $locked->letter_number)) {
                throw ValidationException::withMessages(['status' => 'Surat harus diterbitkan sebelum diselesaikan.']);
            }
            $locked->status = $to;
            $locked->status_note = $note;
            $locked->save();
            $this->log($locked, $from, $actor, $note);

            return $locked;
        });
    }

    private function log(LetterRequest $letter, ?RequestStatus $from, User $actor, ?string $note): void
    {
        $letter->logs()->create(['from_status' => $from, 'to_status' => $letter->status, 'actor_id' => $actor->id, 'note' => $note]);
        Audit::record('request.status', $letter, ['from' => $from?->value, 'to' => $letter->status->value]);
    }
}
