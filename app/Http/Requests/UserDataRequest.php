<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserDataRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->route('user') && ! $this->filled('username')) {
            $identifier = match ($this->input('role')) {
                'siswa' => $this->input('nis'),
                'guru' => $this->input('nip'),
                default => null,
            };
            $this->merge(['username' => $identifier]);
        }
    }

    public function rules(): array
    {
        $account = $this->route('user');
        $role = $account?->role->value ?? $this->input('role');
        $rules = [
            'role' => ['required', Rule::in($account ? [$account->role->value] : ['siswa', 'guru', 'admin'])],
            'username' => ['required', 'string', 'max:50', Rule::unique('users')->ignore($account?->id)],
            'name' => 'required|string|max:100',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($account?->id)],
        ];
        if ($role === 'admin' && ! $account && $this->boolean('confirm_admin')) {
            $rules['current_password'] = 'required|current_password';
        }
        $fields = config('profiles.'.$role, []);
        foreach (array_keys($fields) as $field) {
            $rules[$field] = 'nullable|string|max:255';
        }
        if ($role === 'siswa') {
            $rules['nis'] = ['required', 'string', 'max:50', Rule::unique('student_profiles')->ignore($account?->studentProfile?->id)];
            $rules['nisn'] = ['nullable', 'string', 'max:50', Rule::unique('student_profiles')->ignore($account?->studentProfile?->id)];
            $rules['birth_date'] = 'nullable|date';
            $rules['gender'] = 'nullable|in:L,P';
        } elseif ($role === 'guru') {
            $rules['nip'] = ['nullable', 'string', 'max:50', Rule::unique('teacher_profiles')->ignore($account?->teacherProfile?->id)];
        }

        return $rules;
    }
}
