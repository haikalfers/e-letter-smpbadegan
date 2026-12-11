<?php

namespace App\Http\Requests;

use App\Enums\RequestStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterRequest extends FormRequest
{
    public function rules(): array
    {
        return ['q' => 'nullable|string|max:120', 'from' => 'nullable|date_format:Y-m-d', 'until' => 'nullable|date_format:Y-m-d',
            'status' => ['nullable', Rule::enum(RequestStatus::class)], 'type' => 'nullable|integer', 'action' => 'nullable|string|max:100'];
    }
}
