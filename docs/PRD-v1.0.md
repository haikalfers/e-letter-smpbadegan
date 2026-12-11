# PRD: Sistem Digitalisasi Persuratan TU SMPN 1 Badegan

*Nama kerja: E-Surat SMPN 1 Badegan · Versi 1.0 (Baseline MVP) · 11 Desember 2026*

## Riwayat Revisi

| Versi | Tanggal | Perubahan | Disetujui oleh |
| --- | --- | --- | --- |
| 0.1 | 10 Des 2026 | Draf awal PRD | Internal |
| 0.2 | 11 Des 2026 | Jenis surat menjadi contoh awal, daftar resmi mengikuti data sekolah. Permintaan dokumen ke sekolah digabung menjadi satu paket | Internal |
| 1.0 | 11 Des 2026 | Baseline MVP: ditambah riwayat revisi dan bagian Pengelolaan Perubahan | (menunggu persetujuan sekolah) |

## 1. Latar Belakang dan Tujuan

**Latar belakang.** Pengajuan surat dari siswa dan guru ke Tata Usaha (TU) diasumsikan masih manual: datang langsung, menulis atau mengetik surat, menunggu tanda tangan, lalu dicatat di buku agenda. Akibatnya status surat sulit dilacak, nomor surat rawan bentrok atau salah, arsip rawan hilang, dan pemohon bolak-balik ke TU.

**Tujuan produk**

- Semua pengajuan surat siswa dan guru dilakukan lewat website.
- Pemohon dapat memantau status pengajuan tanpa datang ke TU.
- Surat diterbitkan dengan nomor otomatis dan format baku (PDF).
- Seluruh surat tersimpan sebagai arsip digital yang dapat dicari.

**Indikator keberhasilan (usulan)**

- Seluruh jenis surat MVP dapat diajukan dan diproses lewat sistem.
- Waktu TU menerbitkan surat standar berkurang (target diukur setelah uji coba).
- Tidak ada nomor surat ganda.

## 2. Ruang Lingkup

**Masuk MVP**

- Login dengan 3 role (Admin/TU, Guru, Siswa)
- Manajemen user oleh Admin
- Pengajuan surat melalui form dinamis, dengan lampiran
- Pelacakan status dan riwayat
- Template surat, penerbitan PDF, dan penomoran otomatis
- Arsip surat dengan pencarian dan filter
- Pencatatan surat masuk dan surat keluar resmi (arsip sederhana)
- Rekap sederhana

**Di luar MVP (menunggu arahan Kepala Sekolah)**

- Persetujuan berjenjang (TU → Wakasek → Kepsek)
- Tanda tangan digital dan QR verifikasi keaslian surat
- Notifikasi WhatsApp/email
- Impor massal user dari Excel/Dapodik
- Disposisi surat masuk
- Dashboard statistik lanjutan
- Integrasi sistem lain

## 3. Pengguna dan Hak Akses

| Fitur | Siswa | Guru | Admin (TU) |
| --- | --- | --- | --- |
| Login, ubah profil dan password | ✔ | ✔ | ✔ |
| Ajukan surat (jenis sesuai role) | ✔ | ✔ | ✔ (atas nama pemohon) |
| Lihat riwayat dan status pengajuan sendiri | ✔ | ✔ | – |
| Unduh surat terbit (milik sendiri) | ✔ | ✔ | ✔ (semua) |
| Batalkan pengajuan (selama belum diproses) | ✔ | ✔ | – |
| Kelola user | – | – | ✔ |
| Kelola jenis surat dan template | – | – | ✔ |
| Verifikasi dan proses pengajuan | – | – | ✔ |
| Kelola arsip surat masuk/keluar | – | – | ✔ |
| Lihat rekap dan laporan | – | – | ✔ |
| Pengaturan sistem (kop, nomor, data sekolah) | – | – | ✔ |

Implementasi hak akses memakai kolom `role` (admin, guru, siswa) dengan middleware. Struktur data disiapkan agar dapat dimigrasikan ke Spatie Permission bila muncul role baru (Wakasek, Kepsek).

## 4. Alur Bisnis Utama

1. Pemohon memilih jenis surat, mengisi form dan lampiran, lalu status menjadi **Diajukan**.
2. Admin TU memeriksa pengajuan:
   - Data kurang atau salah → **Perlu Revisi**, pemohon memperbaiki lalu mengajukan kembali.
   - Tidak memenuhi syarat → **Ditolak** (alasan wajib diisi).
   - Valid → **Diproses**, surat dibuat (nomor otomatis dan PDF), lalu **Selesai**.
3. Pemohon mengunduh PDF atau mengambil surat cetak di TU.

**Status pengajuan:** Diajukan, Perlu Revisi, Diproses, Ditolak, Selesai, Dibatalkan. Setiap perubahan status dicatat (siapa, kapan, catatan) agar tahap persetujuan berjenjang dapat ditambahkan kemudian.

**Aturan penting**

- Nomor surat dibuat saat surat diterbitkan, bukan saat diajukan, agar tidak ada nomor terbuang.
- Nomor tidak dapat diubah setelah surat terbit. Koreksi dilakukan lewat penerbitan ulang yang tercatat.
- **\[Asumsi\]** Format nomor: `{kode klasifikasi}/{urut 3 digit}/{kode sekolah}/{bulan romawi}/{tahun}`, dapat diatur Admin, urutan direset tiap tahun. Format final mengikuti ketentuan sekolah.

## 5. Kebutuhan Fungsional per Modul

### 5.1 Autentikasi dan Profil

- FR-01: Login dengan username/NIS/NIP dan password. **\[Asumsi\]** siswa memakai NIS, guru memakai NIP atau email.
- FR-02: Logout, ubah password, dan reset password oleh Admin.
- FR-03: Pembatasan halaman berdasarkan role (middleware).
- FR-04: Akun nonaktif tidak dapat login.

### 5.2 Manajemen User (Admin)

- FR-05: CRUD data siswa (NIS, nama, kelas, dll.) dan guru (NIP, nama, jabatan, dll.).
- FR-06: Pencarian dan filter user (role, kelas, status aktif).
- FR-07: Password awal dibuat otomatis, user diminta menggantinya saat login pertama.
- FR-08: *(Lanjutan)* Impor dari Excel.

### 5.3 Jenis Surat dan Template (Admin)

- FR-09: CRUD jenis surat: nama, kode klasifikasi, target role (siswa/guru/keduanya), status aktif.
- FR-10: Definisi field form per jenis surat (teks, tanggal, pilihan, angka, unggah berkas, wajib/opsional), disimpan fleksibel sebagai JSON.
- FR-11: Template isi surat dengan placeholder, misalnya `{{nama}}`, `{{kelas}}`, `{{tanggal_izin}}`, `{{nomor_surat}}`.
- FR-12: Pengaturan kop surat dan data penandatangan (nama, jabatan, NIP Kepala Sekolah).
- FR-13: Pratinjau template sebelum diaktifkan.

**Jenis surat awal.** Daftar jenis surat resmi ditentukan berdasarkan data dari pihak sekolah. Untuk demo dan pengembangan tahap awal, sistem disertai contoh data:

- Siswa: surat izin, surat keterangan siswa aktif
- Guru: surat tugas

Admin dapat menambah, mengubah, dan menonaktifkan jenis surat melalui aplikasi tanpa perubahan kode.

### 5.4 Pengajuan Surat (Siswa/Guru)

- FR-14: Memilih jenis surat sesuai role, lalu mengisi form dinamis.
- FR-15: Unggah lampiran (PDF/JPG/PNG, batas ukuran misalnya 2 MB per berkas).
- FR-16: Validasi isian sebelum dikirim.
- FR-17: Daftar riwayat dengan filter status dan tanggal, serta halaman detail berisi timeline status.
- FR-18: Batalkan pengajuan selama status masih Diajukan.
- FR-19: Edit dan kirim ulang saat status Perlu Revisi.
- FR-20: Unduh PDF saat status Selesai.

### 5.5 Pemrosesan Pengajuan (Admin TU)

- FR-21: Daftar pengajuan masuk dengan filter (status, jenis, tanggal, pemohon) dan pencarian.
- FR-22: Detail pengajuan: data isian, lampiran, riwayat status.
- FR-23: Aksi: ubah ke Diproses, minta revisi (dengan catatan), tolak (alasan wajib), selesaikan.
- FR-24: Saat diselesaikan, sistem otomatis membuat nomor surat dan PDF dari template. Admin dapat meninjau pratinjau sebelum terbit.
- FR-25: Admin dapat membuat pengajuan atas nama pemohon (untuk pemohon yang datang langsung ke TU).
- FR-26: Penerbitan ulang PDF (tercatat di log).

### 5.6 Arsip Surat

- FR-27: Seluruh surat terbit otomatis masuk arsip.
- FR-28: Pencatatan surat masuk (nomor agenda, pengirim, tanggal, perihal, berkas scan) dan surat keluar resmi non-pengajuan (undangan, edaran, dinas).
- FR-29: Pencarian dan filter arsip (nomor, perihal, tanggal, jenis, pemohon).
- FR-30: Unduh berkas arsip.

### 5.7 Rekap dan Laporan

- FR-31: Rekap jumlah surat per periode, per jenis, dan per status.
- FR-32: Ekspor rekap ke Excel/PDF. **\[Asumsi\]** cukup versi sederhana di MVP.

### 5.8 Log Aktivitas

- FR-33: Pencatatan aksi penting (login Admin, perubahan status, penerbitan, perubahan data master).

## 6. Kebutuhan Non-Fungsional

| Aspek | Kebutuhan |
| --- | --- |
| Keamanan | Password di-hash, proteksi CSRF dan XSS (bawaan Laravel), validasi unggahan (tipe dan ukuran), berkas lampiran disimpan privat dan hanya dapat diakses pemilik atau Admin, HTTPS wajib |
| Privasi data | Data siswa dan guru hanya diakses sesuai role, siswa tidak dapat melihat data siswa lain |
| Performa | Halaman utama termuat kurang dari ±3 detik pada koneksi seluler biasa, beban awal ±500–1.000 user terdaftar |
| Kompatibilitas | Responsif dan nyaman di HP (mayoritas siswa kemungkinan memakai HP), browser modern |
| Ketersediaan | Backup database otomatis berkala (disarankan harian) |
| Pemeliharaan | Kode terstruktur, dokumentasi instalasi, struktur data siap untuk persetujuan berjenjang |
| Hosting | **\[Asumsi\]** shared hosting atau VPS kecil dengan PHP 8.2+ dan MySQL |
| Bahasa | Antarmuka Bahasa Indonesia |

**Stack teknologi (disepakati):** Laravel + Blade + Livewire (secukupnya) + Tailwind CSS + MySQL + DomPDF, dengan Laravel Breeze (Blade) untuk autentikasi.

## 7. Rancangan Data Awal (Tabel Utama)

| Tabel | Isi utama |
| --- | --- |
| `users` | id, nama, identitas login (NIS/NIP/email), password, `role`, status aktif |
| `student_profiles` | user\_id, NIS, NISN, kelas, tempat/tanggal lahir, nama orang tua, dll. |
| `teacher_profiles` | user\_id, NIP, jabatan, golongan, dll. |
| `letter_types` | nama, kode klasifikasi, target role, skema field (JSON), isi template, status aktif |
| `letter_requests` | pemohon, jenis surat, data isian (JSON), status, catatan, nomor surat, tanggal terbit, path PDF |
| `request_attachments` | request\_id, nama berkas, path, tipe |
| `request_status_logs` | request\_id, status lama/baru, pelaku, catatan, waktu |
| `incoming_letters` | nomor agenda, pengirim, nomor/tanggal surat, perihal, berkas |
| `outgoing_letters` | nomor surat, tujuan, tanggal, perihal, berkas |
| `number_sequences` | jenis/tahun, nomor terakhir (dikunci saat penomoran agar tidak bentrok) |
| `school_settings` | nama sekolah, alamat, kop, penandatangan, format nomor |
| `activity_logs` | pelaku, aksi, objek, waktu |

`request_status_logs` dirancang agar tahap persetujuan berjenjang dapat ditambahkan kemudian (tabel `approval_steps`) tanpa merombak tabel inti.

## 8. Asumsi dan Pertanyaan Terbuka untuk Client

**Paket dokumen yang diminta dari sekolah**

1. Daftar jenis surat yang dilayani TU
2. Contoh format dan isi tiap surat
3. Kop surat resmi
4. Format nomor surat yang berlaku
5. Data penandatangan (nama dan NIP Kepala Sekolah)

**Pertanyaan terbuka**

| # | Pertanyaan | Asumsi sementara di PRD |
| --- | --- | --- |
| 1 | Apakah Kepala Sekolah ikut menyetujui surat? | MVP hanya TU yang memproses |
| 2 | Siapa yang menginput akun, dan apakah ada data Excel? | Admin TU input manual, impor Excel menyusul |
| 3 | Surat final ditandatangani basah atau cukup PDF digital? | PDF dapat dicetak lalu ditandatangani basah |
| 4 | Hosting di mana, dan siapa yang membiayai? | Hosting/VPS terpisah |
| 5 | Apakah semua siswa punya akses HP/internet? | Ya, dan Admin dapat mengajukan atas nama siswa |
| 6 | Siapa yang bertanggung jawab merawat sistem setelah serah terima? | Perlu disepakati (pelatihan, garansi, perawatan) |

## 9. Rencana Tahapan Pengerjaan

| Tahap | Isi | Perkiraan |
| --- | --- | --- |
| 0. Persiapan | Finalisasi PRD, setup project dan repo, permintaan paket dokumen ke sekolah. Tahap 1 dan 2 berjalan dengan data contoh. **Template surat final baru dibuat setelah dokumen dari sekolah diterima.** | 2–3 hari |
| 1. Fondasi | Auth Breeze, 3 role, layout Tailwind, manajemen user | ±1 minggu |
| 2. Inti | Jenis surat dan form dinamis, pengajuan, status tracking | ±1,5–2 minggu |
| 3. Penerbitan | Template, penomoran otomatis, PDF DomPDF | ±1 minggu |
| 4. Arsip dan rekap | Arsip surat masuk/keluar, pencarian, rekap | ±1 minggu |
| 5. Pengujian | Uji alur, perbaikan, uji coba dengan TU | ±1 minggu |
| 6. Serah terima | Deploy, backup, panduan pengguna, pelatihan singkat | 3–5 hari |

Perkiraan bersifat kasar untuk satu developer dan dapat disesuaikan. Demo bertahap ke sekolah disarankan di akhir tahap 2 dan tahap 3.

**Risiko yang dicatat.** Jika contoh surat dari sekolah memiliki isian kompleks (tabel, daftar peserta, banyak penandatangan), skema field dan template mungkin perlu penyesuaian. Mitigasi: paket dokumen sekolah diminta sedini mungkin.

## 10. Pengelolaan Perubahan

**Prinsip.** PRD ini adalah baseline yang disepakati bersama, bukan dokumen beku. Setiap perubahan menaikkan versi dan dicatat di tabel Riwayat Revisi (tanggal, isi perubahan, alasan, penyetuju).

**Dua jenis perubahan**

| Jenis | Contoh | Penanganan |
| --- | --- | --- |
| Penyesuaian dalam lingkup | Jenis surat dari sekolah, isi template, format nomor, kop surat | Dikerjakan langsung tanpa biaya tambahan, dicatat di Riwayat Revisi |
| Perubahan di luar lingkup (change request) | Persetujuan berjenjang, QR tanda tangan, notifikasi WhatsApp, impor Dapodik | Dinilai terpisah (dampak, waktu, biaya) dan disepakati sebelum dikerjakan |

**Alur change request**

1. Permintaan dicatat: siapa yang meminta dan apa isinya.
2. Pengembang menilai dampak: bagian PRD yang berubah, tabel database yang terpengaruh, tambahan waktu, dan tambahan biaya bila ada.
3. Pihak sekolah menyetujui secara tertulis (surat, email, atau pesan yang dapat didokumentasikan).
4. PRD diperbarui ke versi baru, lalu perubahan dikerjakan.

Butir "Di luar MVP" pada bagian 2 merupakan daftar antrean change request yang sudah diperkirakan.

## Persetujuan

| Pihak | Nama | Jabatan | Tanda tangan | Tanggal |
| --- | --- | --- | --- | --- |
| Pengembang |  |  |  |  |
| Pihak sekolah |  | Kepala Sekolah / Perwakilan |  |  |
