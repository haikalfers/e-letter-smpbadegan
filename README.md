# E-Surat SMPN 1 Badegan

Aplikasi Tata Usaha untuk menerima pengajuan siswa dan guru, mencatat proses verifikasi, menerbitkan surat bernomor dalam PDF, serta mengelola agenda dan rekap sekolah. Antarmuka memakai Blade, Tailwind dan Livewire. Dokumen disimpan di penyimpanan privat.

## Kebutuhan

Gunakan PHP 8.3 atau lebih baru yang didukung Laravel 13, Composer 2, MySQL 8 dan Node.js 22.12+ untuk membangun aset. Aktifkan PDO MySQL, DOM/XML, XMLWriter, mbstring, fileinfo, OpenSSL dan GD untuk pengolahan kop. Jalankan `composer check-platform-reqs` pada runtime yang digunakan dan periksa GD serta driver PDO dengan `php -m`. PHPUnit lokal juga memerlukan PDO SQLite. Pastikan PHP di terminal, proses web, dan tugas terjadwal memakai versi yang kompatibel. Hosting dengan PHP 8.2 saja perlu ditingkatkan sebelum instalasi.

### PHP untuk terminal Windows

Jika PHP bawaan terminal berasal dari XAMPP 8.2, jalankan `php artisan` seperti biasa. Di Windows, Artisan proyek memilih PHP Laragon yang kompatibel sebelum memuat Composer. Untuk lokasi instalasi khusus, tetapkan `$env:ESURAT_PHP_BINARY` ke lokasi lengkap `php.exe` versi 8.3+.

Untuk menjalankan Composer dan alat CLI lain dengan PHP proyek, jalankan dari direktori proyek di PowerShell:

```powershell
$projectPhp = php -r "echo require 'bootstrap/windows-php.php';"
if ($LASTEXITCODE -eq 0) { $env:Path = (Split-Path $projectPhp) + ';' + $env:Path }
composer check-platform-reqs
```

Pilihan PATH ini berlaku selama sesi terminal tersebut. Untuk akses lewat Apache atau IIS, pilih PHP 8.3+ pada konfigurasi server web.

## Instalasi lokal

1. Pilih revisi yang akan dipasang, lalu pasang dependensi dengan `composer install` dan `npm ci`.
2. Salin `.env.example` menjadi `.env`. Contoh PowerShell: `Copy-Item .env.example .env`.
3. Buat database MySQL khusus, misalnya `e_surat_badegan`, beserta akun database yang memiliki izin pada database tersebut. Atur `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
4. Tetapkan `ADMIN_PASSWORD` ke rahasia acak minimal 8 karakter sebelum seeding pertama. Apit dengan tanda kutip jika berisi karakter khusus. Pertahankan `APP_ENV=local` hanya untuk pengembangan.
5. Jalankan perintah berikut dari direktori proyek.

```sh
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Buka http://127.0.0.1:8000 dan masuk dengan nama pengguna `admin`. Ganti kata sandi saat diminta. Seeder lokal menyediakan siswa `10001`, guru `20001`, dan tiga jenis surat contoh. Kedua akun contoh memakai nilai awal `ADMIN_PASSWORD`. Seeder yang dijalankan ulang mempertahankan kata sandi akun yang sudah ada. Seeder produksi hanya menyiapkan admin dan pengaturan sekolah.

## Pembaruan skema dan sesi

Pada instalasi yang sudah berjalan, cadangkan database dan penyimpanan privat terlebih dahulu. Dalam jendela pemeliharaan, jalankan `php artisan migrate` sebelum melayani permintaan dengan versi baru. Migrasi menambah `users.auth_version` dan menyiapkan baris kunci `letter_number_register` tahun 0 pada `number_sequences`. Baris ini harus tersedia sebelum penerbitan dan pencatatan nomor keluar. Urutan tahunan yang sudah ada dipertahankan.

Default `SESSION_DRIVER=database` memakai tabel `sessions` pada koneksi default. Jika memakai `SESSION_CONNECTION` atau `SESSION_TABLE`, sediakan tabel sesi Laravel dengan kolom `user_id` pada koneksi yang ditunjuk dan izin untuk menghapus sesi. Gunakan koneksi yang sama dengan akun bila penghapusan baris sesi harus ikut transaksi akun. Pada koneksi terpisah, penghapusan sesi dapat tetap berlaku jika perubahan akun dibatalkan.

Sesi tanpa versi atau dengan versi lama meminta login ulang. Reset, perubahan status aktif, penghapusan dan pemulihan mencabut akses sesi lama. Saat mengganti kata sandi sendiri, sesi browser saat ini diperbarui dan sesi lain dicabut. Pemulihan mempertahankan status aktif sebelumnya. TU menyampaikan kata sandi sementara baru secara pribadi kepada pemilik. Pengguna wajib menggantinya setelah masuk.

## Panduan peran

- **Tata Usaha.** Lengkapi Pengaturan, termasuk alamat, kode sekolah, kop, identitas kepala sekolah, dan format nomor. Di menu User, buat akun siswa dan guru lalu sampaikan kata sandi awal secara pribadi. Kata sandi hasil reset ditampilkan pada respons berikutnya. Di Jenis Surat, susun isian dan periksa pratinjau sebelum mengaktifkan layanan.
- **Siswa dan guru.** Masuk dengan nama pengguna dari TU. Buka Ajukan Surat, pilih jenis yang tersedia, isi formulir, lalu unggah lampiran bila diminta. Riwayat memuat status dan catatan TU. Pengajuan berstatus Diajukan dapat dibatalkan. Buka Perbaiki Pengajuan saat diminta revisi. Unduh PDF melalui detail surat yang sudah selesai.
- **Pemrosesan oleh TU.** Pilih pengajuan, periksa isian dan lampiran, lalu proses, minta revisi, atau tolak dengan alasan. Untuk menerbitkan surat, buka pratinjau dan konfirmasikan isinya. Nomor dialokasikan saat penerbitan. Penerbitan ulang memakai salinan surat yang sama dan tercatat dalam log.
- **Agenda dan rekap.** Arsip memuat surat hasil pengajuan. Catat surat resmi lain di Surat Masuk atau Surat Keluar. Menu Rekap dapat difilter berdasarkan periode, jenis, dan status. Tombol Ekspor CSV memakai filter yang sama.

### Menulis template

Isi template berupa teks biasa dengan baris baru. Gunakan `{{nama}}`, `{{username}}`, `{{nis}}`, `{{nisn}}`, `{{nip}}`, `{{kelas}}`, `{{jabatan}}`, `{{nomor_surat}}`, `{{tanggal_surat}}`, `{{kota}}`, `{{nama_kepsek}}`, `{{nip_kepsek}}`, atau `{{jabatan_kepsek}}`. Isian dinamis memakai kunci masing-masing, misalnya `{{tanggal_izin}}`. Placeholder yang belum dikenal menghasilkan teks kosong dan catatan pada log aplikasi. Kop dan blok tanda tangan ditambahkan otomatis.

## Pengujian

```sh
php artisan test
npm run build
```

Suite standar memakai SQLite di memori dan penyimpanan uji. Tes konkurensi MySQL dilewati secara default. Untuk menjalankannya, siapkan instance sementara di `127.0.0.1` dengan database khusus `esurat_numbering_test` yang baru dibuat. Gunakan salinan proyek pengujian terisolasi dengan `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_DATABASE=esurat_numbering_test` dan `ESURAT_MYSQL_TEST=1` pada lingkungan proses agar diwarisi kedua proses penulis. Pastikan koneksi mengarah ke instance sementara dan tidak ada cache konfigurasi. Jalankan `php artisan migrate` tanpa seeder lalu `php artisan test --filter=MySqlNumberingTest`. Gunakan database baru untuk pengulangan karena tes melakukan commit sungguhan.

Gunakan SQLite untuk suite standar. Untuk menguji MySQL, gunakan database kosong khusus pengujian dan arahkan variabel lingkungan proses `DB_CONNECTION`, `DB_DATABASE`, host, port, dan kredensial ke database tersebut. Perintah `php artisan migrate:fresh --seed` **menghapus seluruh tabel pada database tujuan**. Gunakan `php artisan migrate --seed` untuk instalasi biasa.

### Pengujian browser FT-05

Siapkan dependensi proyek dengan Composer dan npm, PHP CLI 8.3+ dengan PDO MySQL, serta biner MySQL 8 dan mysqladmin. Jalankan perintah berikut dari direktori proyek.

```powershell
npx playwright install chromium
# Opsional bila PHP atau MySQL tidak tersedia pada PATH
$env:E2E_PHP = 'C:/laragon/bin/php/<versi>/php.exe'
$env:E2E_MYSQL_BIN = 'C:/laragon/bin/mysql/<versi>/bin/mysqld.exe'
npm run test:e2e
npx playwright show-report
```

Runner membangun aset dan menjalankan aplikasi pada salinan sementara tanpa `.env` atau cache konfigurasi. MySQL memakai direktori data baru, port loopback tersendiri, serta akun dan database sintetis. Sebelum migrasi dan fixture, runner memeriksa database efektif dan direktori data dari koneksi Laravel. Sesi dan berkas tersimpan di salinan tersebut. Cache dan mail menggunakan array. Setiap eksekusi membuat database baru. Server dan direktori sementara dibersihkan setelah tes.

Jika unduhan Chromium tidak tersedia, tetapkan `E2E_CHROMIUM` ke path executable Chromium atau Chrome lokal. Jalankan satu modul dengan `npm run test:e2e -- --grep FT-07` dan ganti ID sesuai modul FT-05 sampai FT-11. Jalankan `npm run test:e2e` untuk seluruh suite. Laporan HTML ada di `playwright-report`. Screenshot dan trace kegagalan ada di `test-results`. Kedua direktori diabaikan Git dan diperbarui pada setiap eksekusi.

## Deployment pada shared hosting atau VPS

1. Pilih PHP web/CLI yang memenuhi kebutuhan di atas dan siapkan MySQL serta HTTPS. Arahkan document root domain ke direktori `public/`. Simpan `.env`, `vendor/`, dan `storage/` di luar document root.
2. Jalankan `composer install --no-dev --optimize-autoloader`. Bangun aset dengan `npm ci` dan `npm run build` di mesin build atau hosting. Sertakan `public/build/` pada paket deployment.
3. Isi konfigurasi produksi, termasuk `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-sekolah`, `SESSION_SECURE_COOKIE=true`, koneksi MySQL dan `ADMIN_PASSWORD`. Buat `APP_KEY` sekali dan simpan dengan aman.
4. Beri proses web akses tulis ke `storage/` dan `bootstrap/cache/`. Jalankan `php artisan migrate --seed --force`, kemudian `php artisan optimize`. Untuk pembaruan, cadangkan data dahulu dan jalankan migrasi biasa.
5. Uji masuk admin, ganti kata sandi, lengkapi data sekolah, dan uji cetak satu surat bersama TU. Lampiran, kop, pindaian dan PDF memakai `storage/app/private/`. Aplikasi melayani unduhan melalui rute terotorisasi. Pengoperasian fitur saat ini cukup dengan proses web, tanpa tautan storage publik atau pekerja antrean.

### Pencadangan harian

Jadwalkan tugas harian lewat cron VPS atau panel hosting. Cadangkan database, direktori privat, dan konfigurasi rahasia ke tujuan terenkripsi dengan akses terbatas. Untuk MySQL, siapkan berkas kredensial khusus backup dengan izin baca hanya untuk pemilik. Contoh perintah pada skrip Linux:

```sh
set -eu
umask 077
stamp=$(date +%F)
mysqldump --defaults-extra-file=/etc/esurat/backup.cnf --single-transaction --no-tablespaces e_surat_badegan > "/backup/esurat/db-$stamp.sql"
tar -czf "/backup/esurat/berkas-$stamp.tar.gz" -C /srv/esurat/storage/app private
```

Siapkan direktori tujuan terlebih dahulu. Salin hasil ke lokasi cadangan terpisah, tetapkan masa retensi bersama sekolah, dan uji pemulihan database serta berkas secara berkala. Untuk salinan database dan berkas pada titik waktu yang sama, jalankan backup selama jendela pemeliharaan.

## Dokumen proyek

- [PRD v1.0](docs/PRD-v1.0.md)
- [Asumsi dan keputusan implementasi](ASSUMPTIONS.md)
- [Daftar dokumen untuk TU](docs/kebutuhan-dokumen.md)
