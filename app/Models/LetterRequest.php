<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LetterRequest extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['form_data' => 'array', 'status' => \App\Enums\RequestStatus::class, 'submitted_at' => 'datetime', 'issued_at' => 'datetime'];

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
        return $this->hasMany(RequestStatusLog::class);
    }
}
