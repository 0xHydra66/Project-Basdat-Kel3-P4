## Sistem Pengelolaan Data Terintegrasi Klinik dan Apotek Alifa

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

Sistem memiliki lima jenis pengguna dengan hak akses dan tanggung jawab yang berbeda:

- **Manajer**
  - Mengelola data pegawai.
  - Melihat laporan operasional klinik dan apotek.
  - Memantau transaksi, kunjungan pasien, serta persediaan dan penjualan obat.

- **Staf Administrasi**
  - Mengelola data pasien.
  - Mendaftarkan pasien untuk melakukan kunjungan.
  - Membuat dan mengelola data kunjungan pasien.
  - Mengatur pendaftaran pasien berdasarkan dokter dan jadwal yang tersedia.

- **Dokter**
  - Melihat antrean kunjungan pasien.
  - Melakukan pemeriksaan pasien.
  - Membuat dan mengelola rekam medis.
  - Membuat resep obat berdasarkan hasil pemeriksaan apabila diperlukan.

- **Apoteker**
  - Melihat antrean resep dari dokter.
  - Memproses resep dan menyiapkan obat.
  - Mengelola transaksi penjualan obat secara langsung.
  - Memperbarui data persediaan obat sesuai transaksi.

- **Kasir**
  - Melihat daftar tagihan medis dan obat.
  - Memproses pembayaran pasien.
  - Menyelesaikan transaksi pembayaran.

## Proses Bisnis Utama

Proses bisnis utama yang diimplementasikan adalah **Pelayanan Pasien dan Penjualan Obat**.

Alur pelayanan pasien dalam sistem:

1. **Pendaftaran:** Staf Administrasi mendaftarkan pasien dan membuat kunjungan baru.
2. **Pemeriksaan:** Dokter memeriksa pasien, mencatat hasil pemeriksaan ke rekam medis, dan membuat resep jika diperlukan.
3. **Pelayanan Obat:** Apoteker memproses resep dan menyiapkan obat untuk pasien.
4. **Pembayaran:** Kasir memproses tagihan medis dan obat hingga pembayaran selesai.
5. **Pelaporan:** Manajer dapat memantau aktivitas operasional melalui laporan sistem.

Selain pelayanan berdasarkan resep dokter, sistem juga mendukung transaksi penjualan obat secara langsung.

## Fitur CRUD

Aplikasi menerapkan operasi CRUD (*Create, Read, Update, Delete*) pada data-data utama sesuai dengan hak akses masing-masing pengguna.

- **Create:** Menambahkan data pasien, kunjungan, rekam medis, resep, dan transaksi.
- **Read:** Menampilkan data pasien, antrean kunjungan, rekam medis, resep, transaksi, serta laporan.
- **Update:** Memperbarui data pasien, kunjungan, pemeriksaan, status resep, persediaan, dan pembayaran.
- **Delete:** Menghapus data tertentu sesuai hak akses dan aturan relasi database.

## Struktur Database

Database yang digunakan bernama `klinik_alifa` dan terdiri dari 18 tabel yang saling berelasi untuk mendukung proses operasional klinik dan apotek.

Salah satu tabel tambahan yang digunakan adalah `Detail_Penjualan_Obat`, yang berfungsi mencatat rincian obat pada transaksi penjualan langsung, termasuk jumlah obat yang terjual.

Database menggunakan beberapa constraint untuk menjaga integritas data, seperti:

- **PRIMARY KEY (PK):** Mengidentifikasi setiap data secara unik.
- **FOREIGN KEY (FK):** Menghubungkan tabel yang saling berelasi.
- **UNIQUE:** Mencegah duplikasi pada kolom tertentu.
- **NOT NULL:** Memastikan kolom wajib memiliki nilai.
- **CHECK:** Membatasi nilai berdasarkan aturan tertentu.

## Cara Setup Database

1. Pastikan layanan **PostgreSQL** sudah aktif.
2. Buka aplikasi DBeaver dan hubungkan ke server PostgreSQL.
3. Buat database baru dengan nama:

   ```sql
   CREATE DATABASE klinik_alifa;
   ```

4. Pilih database `klinik_alifa` pada koneksi DBeaver.
5. Jalankan file SQL utama `klinik_alifa.sql` menggunakan fitur **Execute SQL Script**.
6. Pastikan seluruh tabel berhasil dibuat dan data awal berhasil dimasukkan.

## Konfigurasi dan Menjalankan Aplikasi (XAMPP)

1. Pastikan **XAMPP** dan **PostgreSQL** sudah terpasang.
2. Salin folder proyek ke direktori:

   ```text
   C:\xampp\htdocs\klinik_alifa
   ```

3. Pastikan ekstensi PostgreSQL untuk PHP sudah aktif pada file `php.ini`, terutama:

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

5. Jalankan **Apache** melalui XAMPP Control Panel.
6. Pastikan server PostgreSQL juga sedang berjalan.
7. Buka browser dan akses:

   ```text
   http://localhost/klinik_alifa/
   ```

8. Pilih akun atau peran pengguna yang ingin digunakan untuk mencoba aplikasi.

## Catatan

- Aplikasi dikembangkan untuk keperluan demonstrasi dan pembelajaran Mata Kuliah Basis Data.
- Pastikan konfigurasi koneksi database disesuaikan dengan lingkungan komputer masing-masing.
- Gunakan data simulasi saat melakukan demonstrasi aplikasi.
