<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RequestAttachment extends Model
{
    protected $guarded = ['id'];

    public function letterRequest()
    {
        return $this->belongsTo(LetterRequest::class);
    }
}
