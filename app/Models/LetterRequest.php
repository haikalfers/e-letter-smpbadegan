<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Model;

class LetterRequest extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['submitted_fields' => 'array', 'form_data' => 'array', 'status' => RequestStatus::class, 'submitted_at' => 'datetime', 'issued_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(function (self $letter) {
            if ($letter->getOriginal('letter_number') !== null && $letter->isDirty(['letter_number', 'letter_sequence', 'rendered_content', 'issued_at', 'issued_by'])) {
                throw new \LogicException('Issued letter identity and content are immutable.');
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by')->withTrashed();
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by')->withTrashed();
    }

    public function letterType()
    {
        return $this->belongsTo(LetterType::class)->withTrashed();
    }

    public function attachments()
    {
        return $this->hasMany(RequestAttachment::class);
    }

    public function logs()
    {
        return $this->hasMany(RequestStatusLog::class)->orderBy('id');
    }
}
