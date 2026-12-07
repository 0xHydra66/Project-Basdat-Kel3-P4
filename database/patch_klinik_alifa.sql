-- PATCH untuk database klinik_alifa yang SUDAH dibuat dari versi lama (Fase 3 + patch nullable).
-- Database baru cukup memakai klinik_alifa.sql (sudah memuat semua perubahan ini); JANGAN jalankan patch ini di sana.
-- Jalankan sekali saja. Dibungkus transaksi: jika ada error, semuanya dibatalkan.
BEGIN;

-- (a) Revisi sebelumnya: dua kolom boleh NULL (aman dijalankan ulang)
ALTER TABLE Tagihan_Obat ALTER COLUMN id_resep DROP NOT NULL;
ALTER TABLE Resep_Obat   ALTER COLUMN id_apoteker DROP NOT NULL;

-- (b) Resep_Obat: id_rekam_medis & id_pelanggan diganti id_kunjungan
ALTER TABLE Resep_Obat ADD COLUMN id_kunjungan CHAR(10);
UPDATE Resep_Obat ro SET id_kunjungan = rm.id_kunjungan
  FROM Rekam_Medis rm WHERE rm.id_rekam_medis = ro.id_rekam_medis;
ALTER TABLE Resep_Obat DROP COLUMN id_rekam_medis;   -- FK & UNIQUE kolom ini ikut terhapus
ALTER TABLE Resep_Obat DROP COLUMN id_pelanggan;
ALTER TABLE Resep_Obat ALTER COLUMN id_kunjungan SET NOT NULL;
ALTER TABLE Resep_Obat ADD CONSTRAINT resep_obat_id_kunjungan_key UNIQUE (id_kunjungan);

-- (c) Rekam_Medis: hapus id_rekam_medis, PK pindah ke id_kunjungan
ALTER TABLE Rekam_Medis DROP COLUMN id_rekam_medis;  -- PK lama ikut terhapus
ALTER TABLE Rekam_Medis DROP CONSTRAINT IF EXISTS rekam_medis_id_kunjungan_key;  -- UNIQUE tidak diperlukan lagi
ALTER TABLE Rekam_Medis ADD PRIMARY KEY (id_kunjungan);

-- (d) Resep_Obat.id_kunjungan -> Rekam_Medis (hapus rekam medis = resep ikut terhapus)
ALTER TABLE Resep_Obat ADD CONSTRAINT resep_obat_id_kunjungan_fkey
  FOREIGN KEY (id_kunjungan) REFERENCES Rekam_Medis(id_kunjungan) ON DELETE CASCADE;

-- (e) Tabel baru: rincian obat penjualan tanpa resep (untuk laporan unit terjual)
CREATE TABLE IF NOT EXISTS Detail_Penjualan_Obat (
    no_tagihan_obat CHAR(10) NOT NULL,
    id_obat CHAR(10) NOT NULL,
    jumlah INT NOT NULL CHECK (jumlah > 0),
    subtotal_harga NUMERIC NOT NULL CHECK (subtotal_harga >= 0),
    PRIMARY KEY (no_tagihan_obat, id_obat),
    FOREIGN KEY (no_tagihan_obat) REFERENCES Tagihan_Obat(no_tagihan_obat) ON DELETE CASCADE,
    FOREIGN KEY (id_obat) REFERENCES Obat(id_obat) ON DELETE CASCADE
);

COMMIT;
