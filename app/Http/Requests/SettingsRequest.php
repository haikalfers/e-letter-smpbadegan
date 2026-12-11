<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return ['school_name' => 'required|string|max:150', 'school_address' => 'nullable|string|max:500', 'school_code' => 'required|string|max:20',
            'city' => 'nullable|string|max:100', 'principal_name' => 'nullable|string|max:100', 'principal_title' => 'nullable|string|max:100',
            'principal_nip' => 'nullable|string|max:50', 'letterhead' => 'nullable|file|image|mimes:jpg,jpeg,png|max:2048|dimensions:max_width=4000,max_height=4000',
            'number_format' => ['required', 'string', 'max:100', function ($attribute, $format, $fail) {
                if (! str_contains($format, '{urut}') || ! str_contains($format, '{tahun}') || preg_match('/[{}]/', str_replace(['{kode}', '{urut}', '{kode_sekolah}', '{bulan_romawi}', '{tahun}'], '', $format))) {
                    $fail('Gunakan token yang tersedia dan sertakan {urut} serta {tahun}.');
                }
            }]];
    }
}
