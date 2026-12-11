<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IssueRequest extends FormRequest
{
    public function rules(): array
    {
        return ['confirmed' => 'accepted'];
    }
}
