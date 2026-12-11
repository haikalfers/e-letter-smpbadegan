<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LetterType extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = ['fields_schema' => 'array', 'is_active' => 'boolean', 'requires_attachment' => 'boolean'];

    public function requests()
    {
        return $this->hasMany(LetterRequest::class);
    }
}
