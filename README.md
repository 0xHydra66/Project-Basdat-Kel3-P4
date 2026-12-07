# Sistem Pengelolaan Data Terintegrasi Klinik dan Apotek Alifa

Aplikasi web berbasis **PHP Native** dan **PostgreSQL** untuk mengelola proses operasional Klinik dan Apotek Alifa secara terintegrasi. Sistem ini mencakup pengelolaan data pasien, kunjungan, pemeriksaan medis, resep obat, penjualan obat, hingga pembayaran. Aplikasi dikembangkan untuk memenuhi Tugas Proyek Fase 4 Mata Kuliah Basis Data.

## Anggota Kelompok — Paralel P4 (Kelompok 3)

| **Nama** | **NIM** |
|---|---|
| Syaikhul Akbar | M0403251019 |
| Ghania Fayyaza Safwa |  M0403251066 |
| Reyfando Aulia | M0403251105 |

## Teknologi yang Digunakan

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP Native
- **Database:** PostgreSQL
- **Database Connection:** PDO (PHP Data Objects)
- **Web Server:** Apache (XAMPP)
- **Database Management:** DBeaver
- **Code Editor:** Visual Studio Code

## Fitur Utama per Peran (Role-Based Access Control)

Sistem memiliki lima jenis pengguna dengan hak akses dan tanggung jawab berbeda:

- **Manajer**
  - Mengelola data pegawai.
  - Mengelola jadwal dokter dan layanan klinik.
  - Melihat laporan operasional klinik dan apotek.
  - Memantau transaksi, kunjungan pasien, serta persediaan dan penjualan obat.

- **Staf Administrasi**
  - Mengelola data pasien.
  - Mendaftarkan pasien untuk melakukan kunjungan.
  - Membuat dan mengelola data kunjungan pasien.

- **Dokter**
  - Melihat antrean kunjungan pasien.
  - Melakukan pemeriksaan pasien.
  - Membuat dan mengelola rekam medis.
  - Membuat resep obat apabila diperlukan.

- **Apoteker**
  - Melihat dan memproses antrean resep dokter.
  - Mengelola data obat dan persediaan.
  - Mencatat stok obat masuk.
  - Melakukan penjualan obat secara langsung.

- **Kasir**
  - Melihat daftar tagihan medis dan obat.
  - Memproses pembayaran pasien.
  - Mengelola dan melihat riwayat pembayaran.

## Proses Bisnis Utama

Proses bisnis utama yang diimplementasikan adalah **Pelayanan Pasien dan Penjualan Obat**.

Alur pelayanan pasien dalam sistem:

1. **Pendaftaran:** Staf Administrasi mendaftarkan pasien dan membuat kunjungan baru.
2. **Pemeriksaan:** Dokter memeriksa pasien, mencatat hasil pemeriksaan ke rekam medis, dan membuat resep jika diperlukan.
3. **Pelayanan Obat:** Apoteker memproses resep dan menyiapkan obat untuk pasien.
4. **Pembayaran:** Kasir memproses tagihan medis dan obat hingga pembayaran selesai.
5. **Pelaporan:** Manajer memantau aktivitas operasional melalui laporan sistem.

Selain pelayanan berdasarkan resep dokter, sistem juga mendukung transaksi penjualan obat secara langsung.

## Fitur CRUD

Aplikasi menerapkan operasi CRUD (*Create, Read, Update, Delete*) pada data utama sesuai hak akses masing-masing pengguna.

- **Create:** Menambahkan data pasien, kunjungan, pegawai, jadwal dokter, layanan, obat, dan transaksi.
- **Read:** Menampilkan data pasien, kunjungan, antrean, rekam medis, resep, obat, pembayaran, dan laporan.
- **Update:** Memperbarui data pasien, kunjungan, pemeriksaan, resep, jadwal, persediaan, dan pembayaran.
- **Delete:** Menghapus data tertentu sesuai hak akses dan aturan relasi database.

## Struktur Folder

```text
klinik_alifa/
├── index.php
├── logout.php
├── README.md
├── test_koneksi.php
│
├── admin/
│   ├── index.php
│   ├── kunjungan/
│   │   ├── create.php
│   │   ├── delete.php
│   │   ├── edit.php
│   │   ├── index.php
│   │   ├── _form.php
│   │   └── _lib.php
│   └── pelanggan/
│       ├── create.php
│       ├── delete.php
│       ├── edit.php
│       ├── index.php
│       ├── _form.php
│       └── _lib.php
│
├── apoteker/
│   ├── index.php
│   ├── penjualan.php
│   ├── obat/
│   │   ├── create.php
│   │   ├── delete.php
│   │   ├── edit.php
│   │   ├── index.php
│   │   ├── stok_masuk.php
│   │   ├── _form.php
│   │   └── _lib.php
│   └── resep/
│       ├── index.php
│       └── proses.php
│
├── assets/
│   ├── css/
│   │   └── style.css
│   └── js/
│       └── app.js
│
├── config/
│   ├── auth.php
│   ├── db.php
│   └── helpers.php
│
├── database/
│   └── patch_klinik_alifa.sql
│
├── dokter/
│   ├── antrean.php
│   ├── hapus_rekam.php
│   ├── index.php
│   ├── pasien.php
│   └── pemeriksaan.php
│
├── kasir/
│   ├── index.php
│   ├── pembayaran.php
│   ├── pembayaran_edit.php
│   ├── pembayaran_hapus.php
│   ├── riwayat.php
│   └── tagihan.php
│
├── layout/
│   ├── footer.php
│   ├── header.php
│   ├── icons.php
│   └── sidebar.php
│
└── manajer/
    ├── index.php
    ├── laporan.php
    ├── jadwal/
    │   ├── create.php
    │   ├── delete.php
    │   ├── edit.php
    │   ├── index.php
    │   ├── _form.php
    │   └── _lib.php
    ├── layanan/
    │   ├── create.php
    │   ├── delete.php
    │   ├── edit.php
    │   ├── index.php
    │   ├── _form.php
    │   └── _lib.php
    └── pegawai/
        ├── create.php
        ├── delete.php
        ├── edit.php
        ├── index.php
        ├── _form.php
        └── _lib.php
```

## Konfigurasi dan Menjalankan Aplikasi (XAMPP)

1. Pastikan **XAMPP** dan **PostgreSQL** sudah terpasang dan berjalan.
2. Salin folder proyek ke direktori:

   ```text
   C:\xampp\htdocs\klinik_alifa
   ```

3. Pastikan ekstensi PostgreSQL untuk PHP sudah aktif pada file `php.ini`:

   ```ini
   extension=pdo_pgsql
   ```

4. Sesuaikan konfigurasi koneksi database pada `config/db.php`:

   ```php
   $host = 'localhost';
   $dbname = 'klinik_alifa';
   $user = 'postgres';
   $password = 'password_postgres_anda';
   ```

5. Siapkan database `klinik_alifa` menggunakan file SQL database final yang disertakan.
6. Jalankan **Apache** melalui XAMPP Control Panel.
7. Pastikan layanan PostgreSQL aktif.
8. Buka browser dan akses:

   ```text
   http://localhost/klinik_alifa/
   ```

9. Pilih akun atau peran pengguna untuk mencoba aplikasi.

## Catatan

- Aplikasi dikembangkan untuk keperluan demonstrasi dan pembelajaran Mata Kuliah Basis Data.
- Gunakan data simulasi saat melakukan demonstrasi.
- Sesuaikan konfigurasi koneksi database dengan lingkungan komputer masing-masing.
