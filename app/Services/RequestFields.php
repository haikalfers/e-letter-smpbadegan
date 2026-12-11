<?php

namespace App\Services;

use App\Models\LetterType;
use Illuminate\Validation\Rule;

class RequestFields
{
    public static function fields(LetterType $type): array
    {
        $fields = $type->fields_schema;
        if ($type->requires_attachment && ! collect($fields)->contains(fn ($field) => $field['type'] === 'file' && $field['required'])) {
            $fields[] = ['key' => 'general_attachment', 'type' => 'file', 'label' => 'Lampiran pendukung', 'required' => true];
        }

        return $fields;
    }

    public static function rules(array $fields, array $existing): array
    {
        $rules = [];
        foreach ($fields as $field) {
            $key = $field['key'];
            $file = $field['type'] === 'file';
            $prefix = $file ? 'uploads' : 'data';
            $rules[$prefix.'.'.$key] = [
                $field['required'] && ! ($file && in_array($key, $existing, true)) ? 'required' : 'nullable',
                ...match ($field['type']) {
                    'file' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'], 'number' => ['numeric'],
                    'date' => ['date_format:Y-m-d'], 'select' => ['string', Rule::in($field['options'])],
                    'textarea' => ['string', 'max:5000'], default => ['string', 'max:255'],
                },
            ];
        }
        foreach (['data' => false, 'uploads' => true] as $prefix => $files) {
            $keys = array_column(array_filter($fields, fn ($f) => ($f['type'] === 'file') === $files), 'key');
            $rules[$prefix] = $keys ? ['sometimes', 'array:'.implode(',', $keys)] : ['prohibited'];
        }

        return $rules;
    }
}
