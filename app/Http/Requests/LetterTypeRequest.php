<?php

namespace App\Http\Requests;

use App\Models\LetterType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LetterTypeRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $fields = $this->input('fields_schema', []);
        if (is_array($fields)) {
            foreach ($fields as &$field) {
                if (! is_array($field)) {
                    continue;
                }
                $options = $field['options'] ?? '';
                $field['options'] = is_string($options) ? array_values(array_unique(array_filter(array_map('trim', explode("\n", $options)), fn ($v) => $v !== ''))) : $options;
                $field['required'] = filter_var($field['required'] ?? false, FILTER_VALIDATE_BOOLEAN);
            }
        }
        $slug = $this->input('slug') ?: $this->input('name');
        $this->merge(['slug' => is_string($slug) ? Str::slug($slug) : '', 'fields_schema' => $fields, 'is_active' => $this->boolean('is_active'), 'requires_attachment' => $this->boolean('requires_attachment')]);
    }

    public function rules(): array
    {
        return ['name' => 'required|string|max:150', 'slug' => ['required', 'max:180', Rule::unique('letter_types')->ignore($this->route('type') instanceof LetterType ? $this->route('type')->id : (int) $this->route('type'))], 'code' => 'required|string|max:20', 'target_role' => 'required|in:guru,siswa,semua',
            'description' => 'nullable|string|max:3000', 'template' => 'required|string|max:65000', 'sort_order' => 'required|integer|min:0|max:99999', 'is_active' => 'boolean', 'requires_attachment' => 'boolean',
            'fields_schema' => 'present|array|max:50', 'fields_schema.*' => 'array:label,key,type,required,options', 'fields_schema.*.label' => 'required|string|max:100',
            'fields_schema.*.key' => ['required', 'distinct', 'max:50', 'regex:/^[a-z][a-z0-9_]*$/', 'not_in:general_attachment,nama,username,nis,nisn,nip,kelas,jabatan,nomor_surat,tanggal_surat,kota,nama_kepsek,nip_kepsek,jabatan_kepsek'],
            'fields_schema.*.type' => 'required|in:text,textarea,date,number,select,file', 'fields_schema.*.required' => 'boolean',
            'fields_schema.*.options' => 'required_if:fields_schema.*.type,select|array|max:100', 'fields_schema.*.options.*' => 'required|string|max:255'];
    }
}
