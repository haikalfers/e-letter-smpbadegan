<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterLetterRequest extends FormRequest
{
    public function rules(): array
    {
        $incoming = $this->routeIs('incoming.*');
        $rules = ['letter_number' => ['required', 'string', 'max:255'], 'letter_date' => 'required|date_format:Y-m-d', 'subject' => 'required|string|max:255',
            'notes' => 'nullable|string|max:5000', 'scan' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            ($incoming ? 'sender' : 'destination') => 'required|string|max:255'];
        if ($incoming) {
            $rules['received_date'] = 'required|date_format:Y-m-d';
        } else {
            if ($this->routeIs('outgoing.store') && $this->boolean('automatic_number')) {
                unset($rules['letter_number']);
                $rules['classification_code'] = 'required|string|max:20';
                return $rules;
            }
            $rules['letter_number'][] = Rule::unique('letter_requests', 'letter_number');
            $rules['letter_number'][] = Rule::unique('outgoing_letters')->ignore((int) $this->route('record'));
        }

        return $rules;
    }
}
