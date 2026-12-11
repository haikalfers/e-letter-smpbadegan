<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountRequest extends FormRequest
{
    public function rules(): array
    {
        return $this->routeIs('password.update') ? [
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|max:72|confirmed|different:current_password',
        ] : [
            'name' => 'required|string|max:100',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($this->user())],
        ];
    }
}
