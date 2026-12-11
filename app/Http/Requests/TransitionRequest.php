<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransitionRequest extends FormRequest
{
    public function rules(): array
    {
        return ['status' => 'required|in:diproses,perlu_revisi,ditolak', 'note' => 'required_if:status,perlu_revisi,ditolak|nullable|string|max:3000'];
    }
}
