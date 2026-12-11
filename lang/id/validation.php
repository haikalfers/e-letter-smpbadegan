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
    'attributes' => ['username' => 'Nama pengguna', 'password' => 'Kata sandi', 'current_password' => 'Kata sandi saat ini', 'name' => 'Nama', 'role' => 'Peran', 'email' => 'Surel', 'status' => 'Status', 'note' => 'Catatan', 'fields_schema' => 'Skema isian', 'template' => 'Template', 'code' => 'Kode', 'subject' => 'Perihal', 'file' => 'Berkas', 'scan' => 'Pindaian', 'number_format' => 'Format nomor', 'school_code' => 'Kode sekolah', 'school_name' => 'Nama sekolah', 'letter_number' => 'Nomor surat', 'letter_date' => 'Tanggal surat', 'sender' => 'Pengirim', 'destination' => 'Tujuan', 'received_date' => 'Tanggal diterima', 'uploads' => 'Lampiran', 'data' => 'Data pengajuan', 'from' => 'Tanggal awal', 'until' => 'Tanggal akhir'],
];
