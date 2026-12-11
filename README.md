# E-Surat SMPN 1 Badegan

Proyek layanan persuratan Tata Usaha SMPN 1 Badegan. Tahap persiapan menyediakan halaman awal, konfigurasi Indonesia, serta dependensi untuk pengembangan autentikasi, formulir dan penerbitan surat.

## Menjalankan proyek

Siapkan PHP 8.3+ dengan ekstensi Laravel dan PDO MySQL, Composer 2, MySQL 8, serta Node.js 22.12+ dengan npm. Pada Windows dengan beberapa instalasi PHP, periksa `php -v` dan `composer -V` agar keduanya memakai PHP yang sesuai.

1. Jalankan `composer install` dan `npm ci` di direktori proyek.
2. Salin `.env.example` menjadi `.env`. Buat database MySQL khusus proyek dan pengguna yang dapat melakukan migrasi di database tersebut. Sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` dan `DB_PASSWORD`.
3. Jalankan `php artisan key:generate`, `php artisan migrate --seed` dan `npm run build`.
4. Jalankan `php artisan serve`, lalu buka http://127.0.0.1:8000.

## Verifikasi

Jalankan `php artisan test` untuk menguji aplikasi dengan konfigurasi pengujian terisolasi. Untuk memeriksa migrasi dari awal, arahkan koneksi MySQL ke database uji khusus lalu jalankan `php artisan migrate:fresh --seed`. Perintah ini menghapus semua tabel pada database tujuan.

## Acuan pengembangan

- [PRD v1.0](docs/PRD-v1.0.md) memuat kebutuhan dan urutan pengerjaan. Persetujuan sekolah masih tertunda.
- [Asumsi](ASSUMPTIONS.md) mencatat keputusan sementara untuk fondasi aplikasi.
- [Daftar kebutuhan dokumen sekolah](docs/kebutuhan-dokumen.md) merinci bahan untuk penyiapan template dan penomoran resmi.
