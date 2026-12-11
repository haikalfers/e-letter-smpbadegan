# Asumsi implementasi

- Implementasi mengikuti enam fase master prompt setelah persiapan. Salinan PRD disimpan sesuai naskah yang diterima. Kolom persetujuan sekolah masih kosong.
- Aplikasi memakai PHP 8.3 atau lebih baru sesuai syarat Laravel 13. Hosting yang hanya menyediakan PHP 8.2 tidak kompatibel. Target hosting perlu mendukung PHP 8.3 atau lebih baru, MySQL, dan direktori publik terpisah.
- Tahap fondasi berikutnya mencakup akun, profil, hak akses dan pengelolaan pengguna. Breeze sudah tersedia untuk pembuatan antarmuka Blade pada tahap tersebut.
- Untuk uji coba, TU memasukkan akun dan memproses surat. Siswa memakai NIS, guru memakai NIP atau alamat surel yang disepakati sebagai nama pengguna. TU dapat mewakili pemohon yang kesulitan mengakses internet.
- Surat izin siswa, surat keterangan siswa aktif dan surat tugas guru merupakan contoh untuk pengembangan. Data resmi kop, penandatangan, isi surat dan kode klasifikasi menunggu dokumen sekolah.
- Format awal nomor adalah `{kode}/{urut}/{kode_sekolah}/{bulan_romawi}/{tahun}` dengan urutan tiga digit yang dimulai kembali setiap tahun. PDF dapat dicetak untuk tanda tangan basah.
- PRD menyebut Excel/PDF untuk rekap, sedangkan master prompt menyebut CSV. Format akhir perlu disepakati sebelum tahap rekap.
- Pihak sekolah dan pengembang masih perlu menyepakati penanggung jawab hosting, biaya operasional, pencadangan harian dan pemeliharaan setelah serah terima.
