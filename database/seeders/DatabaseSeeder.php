<?php

namespace Database\Seeders;

use App\Models\SchoolSetting;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminSeeder::class);
        foreach (['school_name' => 'SMPN 1 Badegan', 'school_address' => '', 'school_code' => 'SMPN1', 'city' => 'Ponorogo', 'letterhead_path' => null, 'principal_name' => '', 'principal_nip' => '', 'principal_title' => 'Kepala Sekolah', 'number_format' => config('school.number_format')] as $key => $value) {
            SchoolSetting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        if (app()->environment('local')) {
            $this->call(DemoSeeder::class);
        }
    }
}
