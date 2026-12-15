<?php

return [
    'required' => ':attribute wajib diisi.', 'required_if' => ':attribute wajib diisi untuk pilihan ini.', 'present' => ':attribute harus tersedia.',
    'string' => ':attribute harus berupa teks.', 'email' => 'Alamat surel tidak valid.', 'unique' => ':attribute sudah digunakan.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.', 'different' => ':attribute harus berbeda dari kata sandi saat ini.', 'current_password' => 'Kata sandi saat ini salah.',
    'min' => ['string' => ':attribute minimal :min karakter.', 'numeric' => ':attribute minimal :min.', 'array' => ':attribute minimal berisi :min pilihan.'],
    'max' => ['string' => ':attribute maksimal :max karakter.', 'numeric' => ':attribute maksimal :max.', 'array' => ':attribute maksimal berisi :max isian.', 'file' => 'Ukuran :attribute maksimal :max KB.'],
    'numeric' => ':attribute harus berupa angka.', 'integer' => ':attribute harus berupa bilangan bulat.', 'date' => ':attribute harus berupa tanggal.',
    'date_format' => 'Format tanggal :attribute tidak valid.', 'in' => 'Pilihan :attribute tidak valid.', 'not_in' => ':attribute memakai nilai yang dicadangkan.',
    'array' => 'Susunan :attribute tidak valid.', 'boolean' => 'Nilai :attribute tidak valid.', 'regex' => 'Format :attribute tidak valid.',
    'distinct' => 'Nilai :attribute harus unik.', 'accepted' => 'Centang konfirmasi sebelum melanjutkan.', 'enum' => 'Pilihan :attribute tidak valid.',
    'file' => ':attribute harus berupa berkas.', 'mimes' => 'Jenis berkas :attribute harus :values.', 'image' => ':attribute harus berupa gambar.',
    'dimensions' => 'Ukuran dimensi gambar tidak sesuai.', 'uploaded' => 'Berkas gagal diunggah.', 'prohibited' => 'Isian :attribute tidak tersedia pada formulir ini.',
    'exists' => 'Pilihan :attribute tidak ditemukan.',
    'after_or_equal' => ':attribute tidak boleh sebelum :date.',
    'attributes' => [
        ...config('profiles.siswa'), ...config('profiles.guru'),
        'fields_schema.*.label' => 'Label isian', 'fields_schema.*.key' => 'Kunci isian', 'fields_schema.*.type' => 'Tipe isian',
        'fields_schema.*.options' => 'Daftar pilihan', 'fields_schema.*.options.*' => 'Opsi', 'fields_schema.*.required' => 'Ketentuan wajib',
        'target_role' => 'Pemohon', 'description' => 'Keterangan', 'slug' => 'Identitas URL', 'sort_order' => 'Urutan',
        'letterhead' => 'Kop surat', 'principal_name' => 'Nama kepala sekolah', 'principal_nip' => 'NIP kepala sekolah',
        'principal_title' => 'Jabatan penandatangan', 'city' => 'Kota', 'school_address' => 'Alamat sekolah',
        'classification_code' => 'Kode klasifikasi', 'automatic_number' => 'Nomor otomatis', 'notes' => 'Catatan',
        'action' => 'Tindakan', 'type' => 'Jenis surat', 'q' => 'Pencarian', 'user_id' => 'Pemohon', 'letter_type_id' => 'Jenis surat',
        'username' => 'Nama pengguna', 'password' => 'Kata sandi', 'current_password' => 'Kata sandi saat ini', 'name' => 'Nama', 'role' => 'Peran', 'email' => 'Surel', 'status' => 'Status', 'note' => 'Catatan', 'fields_schema' => 'Skema isian', 'template' => 'Template', 'code' => 'Kode', 'subject' => 'Perihal', 'file' => 'Berkas', 'scan' => 'Pindaian', 'number_format' => 'Format nomor', 'school_code' => 'Kode sekolah', 'school_name' => 'Nama sekolah', 'letter_number' => 'Nomor surat', 'letter_date' => 'Tanggal surat', 'sender' => 'Pengirim', 'destination' => 'Tujuan', 'received_date' => 'Tanggal diterima', 'uploads' => 'Lampiran', 'data' => 'Data pengajuan', 'from' => 'Tanggal awal', 'until' => 'Tanggal akhir'],
];
