<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestStatusLog extends Model
{
    const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['from_status' => \App\Enums\RequestStatus::class, 'to_status' => \App\Enums\RequestStatus::class];

    public function letterRequest()
    {
        return $this->belongsTo(LetterRequest::class);
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
