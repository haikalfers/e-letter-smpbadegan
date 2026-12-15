<?php

use App\Models\LetterRequest;
use App\Models\LetterType;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/vendor/autoload.php';

$app = require __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

if (! $app->environment('testing') || $app->configurationIsCached() || is_file(__DIR__.'/.env')
    || ! is_dir(__DIR__.'/mysql-data') || config('database.default') !== 'mysql'
    || config('database.connections.mysql.host') !== '127.0.0.1'
    || config('database.connections.mysql.database') !== 'esurat_playwright'
    || config('database.connections.mysql.url')) {
    throw new RuntimeException('Unsafe test configuration.');
}

$connection = DB::connection();
$target = $connection->selectOne('SELECT DATABASE() AS db_name, @@datadir AS data_dir');
if ($target->db_name !== 'esurat_playwright' || realpath($target->data_dir) !== realpath(__DIR__.'/mysql-data')) {
    throw new RuntimeException('Unexpected MySQL instance.');
}

echo "Verified MySQL esurat_playwright on the disposable data directory.\n";
if ($kernel->call('migrate', ['--force' => true, '--no-interaction' => true]) !== 0) {
    throw new RuntimeException('Test migration failed.');
}

foreach (['selection', 'fields', 'required', 'attachments', 'submission'] as $scenario) {
    User::factory()->create([
        'username' => 'e2e-'.$scenario,
        'name' => 'Siswa Sintetis '.$scenario,
        'password' => getenv('E2E_PASSWORD'),
    ]);
}

foreach ([
    'teacher' => 'guru', 'admin' => 'admin', 'workflow' => 'siswa', 'issuer' => 'siswa',
    'archive' => 'siswa', 'report' => 'siswa', 'owner' => 'siswa', 'other' => 'siswa',
    'other-teacher' => 'guru', 'inactive' => 'siswa', 'deleted' => 'siswa',
] as $scenario => $role) {
    $user = User::factory()->create([
        'username' => 'e2e-'.$scenario,
        'name' => 'Pengguna Sintetis '.$scenario,
        'password' => getenv('E2E_PASSWORD'),
        'role' => $role,
        'is_active' => $scenario !== 'inactive',
    ]);
    if ($scenario === 'deleted') {
        $user->delete();
    }
}

$fields = [
    ['key' => 'purpose', 'label' => 'Keperluan uji', 'type' => 'text', 'required' => true],
    ['key' => 'notes', 'label' => 'Catatan uji', 'type' => 'textarea', 'required' => false],
    ['key' => 'quantity', 'label' => 'Jumlah uji', 'type' => 'number', 'required' => true],
    ['key' => 'needed', 'label' => 'Tanggal uji', 'type' => 'date', 'required' => true],
    ['key' => 'delivery', 'label' => 'Pilihan uji', 'type' => 'select', 'required' => true, 'options' => ['Elektronik', 'Cetak']],
    ['key' => 'proof', 'label' => 'Bukti uji', 'type' => 'file', 'required' => true],
];

foreach ([
    ['student', 'Surat siswa E2E', 'siswa', true, $fields],
    ['shared', 'Surat bersama E2E', 'semua', true, []],
    ['inactive', 'Surat nonaktif E2E', 'semua', false, []],
    ['teacher', 'Surat guru E2E', 'guru', true, $fields],
] as [$slug, $name, $role, $active, $schema]) {
    LetterType::create([
        'slug' => $slug, 'name' => $name, 'target_role' => $role, 'is_active' => $active,
        'code' => 'E2E', 'template' => '{{nama}} | {{purpose}} | {{nomor_surat}}', 'fields_schema' => $schema,
    ]);
}

$reporter = User::where('username', 'e2e-report')->sole();
foreach ([
    ['student', 'diajukan', '2033-06-07'],
    ['student', 'diajukan', '2033-06-07'],
    ['student', 'ditolak', '2033-06-07'],
    ['shared', 'diajukan', '2033-06-07'],
    ['student', 'diajukan', '2033-06-08'],
] as $index => [$slug, $status, $date]) {
    LetterRequest::create([
        'ticket_code' => 'REQ-E2E-REPORT-'.($index + 1),
        'user_id' => $reporter->id,
        'created_by' => $reporter->id,
        'letter_type_id' => LetterType::where('slug', $slug)->sole()->id,
        'form_data' => [],
        'submitted_at' => $date.' 12:00:00',
        'status' => $status,
    ]);
}

User::factory()->create([
    'username' => 'e2e-first-login',
    'name' => 'Siswa Sintetis Baru',
    'password' => getenv('E2E_PASSWORD'),
    'must_change_password' => true,
]);
