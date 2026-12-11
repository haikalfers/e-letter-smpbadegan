<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\LetterType;
use App\Models\User;
use App\Services\RequestFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class SubmissionRequest extends FormRequest
{
    public LetterType $type;

    public User $owner;

    public function authorize(): bool
    {
        if ($letter = $this->route('letter')) {
            $this->owner = $letter->user;
            $this->type = $letter->letterType;

            return Gate::allows('revise', $letter);
        }
        $this->owner = $this->user()->role === Role::Admin ? User::where('is_active', true)->whereIn('role', ['guru', 'siswa'])->findOrFail($this->integer('user_id')) : $this->user();
        $this->type = LetterType::where('is_active', true)->findOrFail($this->integer('letter_type_id'));

        return in_array($this->type->target_role, ['semua', $this->owner->role->value], true);
    }

    public function attributes(): array
    {
        $labels = [];
        foreach ($this->route('letter')?->submitted_fields ?? RequestFields::fields($this->type) as $field) {
            $labels[($field['type'] === 'file' ? 'uploads.' : 'data.').$field['key']] = $field['label'];
        }

        return $labels;
    }

    public function rules(): array
    {
        $existing = $this->route('letter')?->attachments()->pluck('field_key')->all() ?? [];

        return RequestFields::rules($this->route('letter')?->submitted_fields ?? RequestFields::fields($this->type), $existing);
    }
}
