<?php

namespace Database\Seeders;

use App\Models\LetterType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }
        foreach (['siswa' => '10001', 'guru' => '20001'] as $role => $username) {
            $user = User::firstOrCreate(['username' => $username], [
                'name' => ucfirst($role).' Contoh', 'role' => $role, 'password' => config('school.admin_password'),
            ]);
            if ($role === 'siswa') {
                $user->studentProfile()->firstOrCreate([], ['nis' => $username, 'class_name' => 'VII A']);
            } else {
                $user->teacherProfile()->firstOrCreate([], ['nip' => $username]);
            }
        }
        foreach ([['Surat Izin Siswa', 'siswa', 'IZ', 'tanggal_izin', 'Tanggal izin', 'date'],
            ['Surat Keterangan Siswa Aktif', 'siswa', 'SA', 'keperluan', 'Keperluan', 'text'],
            ['Surat Tugas Guru', 'guru', 'TG', 'kegiatan', 'Kegiatan', 'text']] as [$name,$role,$code,$key,$label,$type]) {
            LetterType::firstOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'target_role' => $role, 'code' => $code,
                'fields_schema' => [['key' => $key, 'label' => $label, 'type' => $type, 'required' => true]],
                'template' => $name."\nNomor {{nomor_surat}}\nNama {{nama}}\n".$label.' {{'.$key.'}}',
            ]);
        }
    }
}
