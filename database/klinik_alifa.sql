-- ======================= (A) CREATE TABLE ============================

-- 1. Pelanggan
CREATE TABLE Pelanggan (
    id_pelanggan CHAR(10) PRIMARY KEY,
    nama_pelanggan VARCHAR(40) NOT NULL,
    no_telepon VARCHAR(16) NOT NULL,
    alamat VARCHAR(100) NOT NULL
);
 
-- 2. Pasien (Subclass dari Pelanggan)
CREATE TABLE Pasien (
    id_pelanggan CHAR(10) PRIMARY KEY,
    tgl_lahir DATE NOT NULL,
    jenis_kelamin CHAR(1) NOT NULL CHECK (jenis_kelamin IN ('L', 'P')),
    golongan_darah VARCHAR(3) CHECK (golongan_darah IN ('A', 'B', 'AB', 'O', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-')),
    no_rm CHAR(8) NOT NULL UNIQUE,
    FOREIGN KEY (id_pelanggan) REFERENCES Pelanggan(id_pelanggan) ON DELETE CASCADE
);
 
-- 3. Pegawai
CREATE TABLE Pegawai (
    id_pegawai CHAR(10) PRIMARY KEY,
    nama_pegawai VARCHAR(40) NOT NULL,
    no_telepon VARCHAR(16) NOT NULL,
    status_kepegawaian VARCHAR(15) NOT NULL CHECK (
        status_kepegawaian IN ('Tetap', 'Kontrak', 'Mitra', 'Paruh Waktu', 'Magang', 'Outsourcing')
    )
);
 
-- 4. Staf_Administrasi (Subclass dari Pegawai)
CREATE TABLE Staf_Administrasi (
    id_pegawai CHAR(10) PRIMARY KEY,
    posisi_kerja VARCHAR(30) NOT NULL,
    FOREIGN KEY (id_pegawai) REFERENCES Pegawai(id_pegawai) ON DELETE CASCADE
);
 
-- 5. Tenaga_Medis (Subclass dari Pegawai)
CREATE TABLE Tenaga_Medis (
    id_pegawai CHAR(10) PRIMARY KEY,
    no_str CHAR(16) NOT NULL UNIQUE,
    no_sip CHAR(16) NOT NULL UNIQUE,
    spesialisasi VARCHAR(80),
    FOREIGN KEY (id_pegawai) REFERENCES Pegawai(id_pegawai) ON DELETE CASCADE
);
 
-- 6. Apoteker (Subclass dari Pegawai)
CREATE TABLE Apoteker (
    id_pegawai CHAR(10) PRIMARY KEY,
    no_str CHAR(16) NOT NULL UNIQUE,
    no_sipa CHAR(16) NOT NULL UNIQUE,
    FOREIGN KEY (id_pegawai) REFERENCES Pegawai(id_pegawai) ON DELETE CASCADE
);
 
-- 7. Kasir (Subclass dari Pegawai)
CREATE TABLE Kasir (
    id_pegawai CHAR(10) PRIMARY KEY,
    no_mesin_kasir INT NOT NULL UNIQUE,
    FOREIGN KEY (id_pegawai) REFERENCES Pegawai(id_pegawai) ON DELETE CASCADE
);
 
-- 8. Jadwal_Praktik
CREATE TABLE Jadwal_Praktik (
    id_pegawai CHAR(10) NOT NULL,
    hari CHAR(6) NOT NULL CHECK (hari IN ('Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu')),
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL CHECK (jam_selesai > jam_mulai),
    PRIMARY KEY (id_pegawai, hari, jam_mulai),
    FOREIGN KEY (id_pegawai) REFERENCES Tenaga_Medis(id_pegawai) ON DELETE CASCADE
);
 
-- 9. Layanan_Medis
CREATE TABLE Layanan_Medis (
    id_layanan CHAR(10) PRIMARY KEY,
    nama_layanan VARCHAR(25) NOT NULL,
    tarif NUMERIC NOT NULL CHECK (tarif >= 0)
);
 
-- 10. Kunjungan
CREATE TABLE Kunjungan (
    id_kunjungan CHAR(10) PRIMARY KEY,
    id_pasien CHAR(10) NOT NULL,
    id_staf_admin CHAR(10) NOT NULL,
    id_tenaga_medis CHAR(10) NOT NULL,
    id_kunjungan_asal CHAR(10),
    tgl_kunjungan DATE NOT NULL,
    keluhan_awal TEXT NOT NULL,
    status_pembayaran VARCHAR(12) NOT NULL DEFAULT 'Belum Lunas' CHECK (
        status_pembayaran IN ('Belum Lunas', 'Lunas', 'Batal')
    ),
    FOREIGN KEY (id_pasien) REFERENCES Pasien(id_pelanggan) ON DELETE CASCADE,
    FOREIGN KEY (id_staf_admin) REFERENCES Staf_Administrasi(id_pegawai) ON DELETE CASCADE,
    FOREIGN KEY (id_tenaga_medis) REFERENCES Tenaga_Medis(id_pegawai) ON DELETE CASCADE,
    FOREIGN KEY (id_kunjungan_asal) REFERENCES Kunjungan(id_kunjungan) ON DELETE SET NULL
);
 
-- 11. Detail_Layanan_Kunjungan
CREATE TABLE Detail_Layanan_Kunjungan (
    id_kunjungan CHAR(10) NOT NULL,
    id_layanan CHAR(10) NOT NULL,
    subtotal_tarif NUMERIC NOT NULL CHECK (subtotal_tarif >= 0),
    PRIMARY KEY (id_kunjungan, id_layanan),
    FOREIGN KEY (id_kunjungan) REFERENCES Kunjungan(id_kunjungan) ON DELETE CASCADE,
    FOREIGN KEY (id_layanan) REFERENCES Layanan_Medis(id_layanan) ON DELETE CASCADE
);
 
-- 12. Rekam_Medis
CREATE TABLE Rekam_Medis (
    id_kunjungan CHAR(10) PRIMARY KEY,
    id_tenaga_medis CHAR(10) NOT NULL,
    diagnosa TEXT NOT NULL,
    tindakan_medis TEXT NOT NULL,
    FOREIGN KEY (id_kunjungan) REFERENCES Kunjungan(id_kunjungan) ON DELETE CASCADE,
    FOREIGN KEY (id_tenaga_medis) REFERENCES Tenaga_Medis(id_pegawai) ON DELETE CASCADE
);
 
-- 13. Obat
CREATE TABLE Obat (
    id_obat CHAR(10) PRIMARY KEY,
    nama_obat VARCHAR(50) NOT NULL,
    golongan_obat VARCHAR(15) NOT NULL CHECK (golongan_obat IN ('Bebas', 'Bebas Terbatas', 'Keras')),
    satuan VARCHAR(10) NOT NULL,
    harga_satuan NUMERIC NOT NULL CHECK (harga_satuan > 0),
    stok INT NOT NULL CHECK (stok >= 0),
    tgl_kedaluwarsa DATE NOT NULL
);
 
-- 14. Resep_Obat
CREATE TABLE Resep_Obat (
    id_resep CHAR(10) PRIMARY KEY,
    id_kunjungan CHAR(10) NOT NULL UNIQUE,
    id_apoteker CHAR(10),   -- REVISI Fase 4: boleh NULL (diisi saat apoteker memproses resep)
    tgl_resep DATE NOT NULL,
    status_proses VARCHAR(15) NOT NULL DEFAULT 'Menunggu' CHECK (
        status_proses IN ('Menunggu', 'Diproses', 'Selesai')
    ),
    status_penebusan VARCHAR(15) NOT NULL DEFAULT 'Belum Ditebus' CHECK (
        status_penebusan IN ('Belum Ditebus', 'Sudah Ditebus')
    ),
    FOREIGN KEY (id_kunjungan) REFERENCES Rekam_Medis(id_kunjungan) ON DELETE CASCADE,
    FOREIGN KEY (id_apoteker) REFERENCES Apoteker(id_pegawai) ON DELETE CASCADE
);
 
-- 15. Detail_Resep_Obat
CREATE TABLE Detail_Resep_Obat (
    id_resep CHAR(10) NOT NULL,
    id_obat CHAR(10) NOT NULL,
    jumlah INT NOT NULL CHECK (jumlah > 0),
    aturan_pakai VARCHAR(50) NOT NULL,
    subtotal_harga NUMERIC NOT NULL CHECK (subtotal_harga >= 0),
    PRIMARY KEY (id_resep, id_obat),
    FOREIGN KEY (id_resep) REFERENCES Resep_Obat(id_resep) ON DELETE CASCADE,
    FOREIGN KEY (id_obat) REFERENCES Obat(id_obat) ON DELETE CASCADE
);
 
-- 16. Tagihan_Medis
CREATE TABLE Tagihan_Medis (
    no_tagihan_medis CHAR(10) PRIMARY KEY,
    id_kunjungan CHAR(10) NOT NULL UNIQUE,
    tgl_tagihan DATE NOT NULL,
    total_biaya NUMERIC NOT NULL CHECK (total_biaya >= 0),
    status_pembayaran VARCHAR(15) NOT NULL DEFAULT 'Belum Lunas' CHECK (
        status_pembayaran IN ('Belum Lunas', 'Lunas', 'Batal')
    ),
    FOREIGN KEY (id_kunjungan) REFERENCES Kunjungan(id_kunjungan) ON DELETE CASCADE
);
 
-- 17. Tagihan_Obat
CREATE TABLE Tagihan_Obat (
    no_tagihan_obat CHAR(10) PRIMARY KEY,
    id_resep CHAR(10) UNIQUE,   -- REVISI Fase 4: boleh NULL (penjualan obat tanpa resep)
    id_pelanggan CHAR(10) NOT NULL,
    tgl_penebusan DATE NOT NULL,
    total_biaya NUMERIC NOT NULL CHECK (total_biaya >= 0),
    status_pembayaran VARCHAR(15) NOT NULL DEFAULT 'Belum Lunas' CHECK (
        status_pembayaran IN ('Belum Lunas', 'Lunas', 'Batal')
    ),
    FOREIGN KEY (id_resep) REFERENCES Resep_Obat(id_resep) ON DELETE CASCADE,
    FOREIGN KEY (id_pelanggan) REFERENCES Pelanggan(id_pelanggan) ON DELETE CASCADE
);
 
-- 18. Pembayaran
CREATE TABLE Pembayaran (
    id_pembayaran CHAR(10) PRIMARY KEY,
    no_tagihan_medis CHAR(10),
    no_tagihan_obat CHAR(10),
    id_kasir CHAR(10) NOT NULL,
    tgl_bayar DATE NOT NULL,
    jumlah_bayar NUMERIC NOT NULL CHECK (jumlah_bayar > 0),
    metode_pembayaran VARCHAR(10) NOT NULL CHECK (
        metode_pembayaran IN ('Tunai', 'Transfer', 'Debit', 'QRIS')
    ),
    FOREIGN KEY (no_tagihan_medis) REFERENCES Tagihan_Medis(no_tagihan_medis) ON DELETE CASCADE,
    FOREIGN KEY (no_tagihan_obat) REFERENCES Tagihan_Obat(no_tagihan_obat) ON DELETE CASCADE,
    FOREIGN KEY (id_kasir) REFERENCES Kasir(id_pegawai) ON DELETE CASCADE,
    CONSTRAINT chk_pembayaran_eksklusif CHECK (
        (no_tagihan_medis IS NOT NULL AND no_tagihan_obat IS NULL) OR
        (no_tagihan_medis IS NULL AND no_tagihan_obat IS NOT NULL)
    )
);

-- 19. Detail_Penjualan_Obat (rincian obat pada Tagihan_Obat tanpa resep)
CREATE TABLE Detail_Penjualan_Obat (
    no_tagihan_obat CHAR(10) NOT NULL,
    id_obat CHAR(10) NOT NULL,
    jumlah INT NOT NULL CHECK (jumlah > 0),
    subtotal_harga NUMERIC NOT NULL CHECK (subtotal_harga >= 0),
    PRIMARY KEY (no_tagihan_obat, id_obat),
    FOREIGN KEY (no_tagihan_obat) REFERENCES Tagihan_Obat(no_tagihan_obat) ON DELETE CASCADE,
    FOREIGN KEY (id_obat) REFERENCES Obat(id_obat) ON DELETE CASCADE
);

-- ======================= (B) INSERT DATA =============================

-- 1. INSERT DATA PELANGGAN
INSERT INTO Pelanggan (id_pelanggan, nama_pelanggan, no_telepon, alamat)
VALUES
('PL-2600001', 'Andi Saputra', '081234567801', 'Jl. Dramaga No. 10, Bogor'),
('PL-2600002', 'Siti Rahmawati', '081234567802', 'Jl. Merdeka No. 15, Bogor'),
('PL-2600003', 'Budi Santoso', '081234567803', 'Jl. Pajajaran No. 20, Bogor'),
('PL-2600004', 'Dewi Anggraini', '081234567804', 'Jl. Raya Cibanteng No. 5, Bogor'),
('PL-2600005', 'Rizky Pratama', '081234567805', 'Jl. Babakan No. 8, Bogor');


-- 2. INSERT DATA PASIEN
INSERT INTO Pasien (id_pelanggan, tgl_lahir, jenis_kelamin, golongan_darah, no_rm)
VALUES
('PL-2600001', '2002-04-12', 'L', 'O+', '26000001'),
('PL-2600002', '1998-08-21', 'P', 'A+', '26000002'),
('PL-2600003', '2000-01-15', 'L', 'B+', '26000003'),
('PL-2600004', '2003-11-30', 'P', 'AB+', '26000004'),
('PL-2600005', '1995-06-05', 'L', 'O-', '26000005');


-- 3. INSERT DATA PEGAWAI
INSERT INTO Pegawai (id_pegawai, nama_pegawai, no_telepon, status_kepegawaian)
VALUES
('PG-2600001', 'Nur Aisyah', '081234567811', 'Tetap'),
('PG-2600002', 'Dimas Prakoso', '081234567812', 'Tetap'),
('PG-2600003', 'Rina Oktaviani', '081234567813', 'Kontrak'),
('PG-2600004', 'Fajar Hidayat', '081234567814', 'Tetap'),
('PG-2600005', 'Maya Salsabila', '081234567815', 'Kontrak'),
('PG-2600006', 'Dr. Aditya Putra', '081234567816', 'Tetap'),
('PG-2600007', 'Dr. Citra Lestari', '081234567817', 'Tetap'),
('PG-2600008', 'Dr. Bima Nugraha', '081234567818', 'Kontrak'),
('PG-2600009', 'Dr. Nadia Permata', '081234567819', 'Tetap'),
('PG-2600010', 'Dr. Yoga Firmansyah', '081234567820', 'Kontrak'),
('PG-2600011', 'Apt. Siska Amelia', '081234567821', 'Tetap'),
('PG-2600012', 'Apt. Rafi Maulana', '081234567822', 'Tetap'),
('PG-2600013', 'Apt. Intan Puspita', '081234567823', 'Kontrak'),
('PG-2600014', 'Apt. Farhan Akbar', '081234567824', 'Tetap'),
('PG-2600015', 'Apt. Laila Fitri', '081234567825', 'Kontrak'),
('PG-2600016', 'Eko Setiawan', '081234567826', 'Tetap'),
('PG-2600017', 'Putri Maharani', '081234567827', 'Kontrak'),
('PG-2600018', 'Rangga Saputra', '081234567828', 'Tetap'),
('PG-2600019', 'Nisa Khairunnisa', '081234567829', 'Tetap'),
('PG-2600020', 'Arif Kurniawan', '081234567830', 'Kontrak');


-- 4. INSERT DATA STAF_ADMINISTRASI
INSERT INTO Staf_Administrasi (id_pegawai, posisi_kerja)
VALUES
('PG-2600001', 'Petugas Pendaftaran'),
('PG-2600002', 'Administrasi Umum'),
('PG-2600003', 'Petugas Pendaftaran'),
('PG-2600004', 'Administrasi Umum'),
('PG-2600005', 'Petugas Rekam Medis');


-- 5. INSERT DATA TENAGA_MEDIS
INSERT INTO Tenaga_Medis (id_pegawai, no_str, no_sip, spesialisasi)
VALUES
('PG-2600006', '111982210123456', 'DR11712501011221', 'Dokter Umum'),
('PG-2600007', '112992210123457', 'DR11062502004812', 'Dokter Anak'),
('PG-2600008', '111972210123458', 'DG11732503003113', 'Dokter Gigi'),
('PG-2600009', '112962210123459', 'DR11742504005214', 'Dokter Kulit'),
('PG-2600010', '111952210123460', 'DR11082505006315', 'Dokter Umum');


-- 6. INSERT DATA APOTEKER
INSERT INTO Apoteker (id_pegawai, no_str, no_sipa)
VALUES
('PG-2600011', '1102952200123451', 'AP11712501001921'),
('PG-2600012', '1101942200123452', 'AP11062502001922'),
('PG-2600013', '1102962300123453', 'AP11732503001923'),
('PG-2600014', '1101932300123454', 'AP11742504001924'),
('PG-2600015', '1102972400123455', 'AP11082505001925');


-- 7. INSERT DATA KASIR
INSERT INTO Kasir (id_pegawai, no_mesin_kasir)
VALUES
('PG-2600016', 101),
('PG-2600017', 102),
('PG-2600018', 103),
('PG-2600019', 104),
('PG-2600020', 105);


-- 8. INSERT DATA JADWAL_PRAKTIK
INSERT INTO Jadwal_Praktik (id_pegawai, hari, jam_mulai, jam_selesai)
VALUES
('PG-2600006', 'Senin', '08:00', '12:00'),
('PG-2600007', 'Selasa', '09:00', '13:00'),
('PG-2600008', 'Rabu', '08:00', '12:00'),
('PG-2600009', 'Kamis', '10:00', '14:00'),
('PG-2600010', 'Jumat', '08:00', '12:00');


-- 9. INSERT DATA LAYANAN_MEDIS
INSERT INTO Layanan_Medis (id_layanan, nama_layanan, tarif)
VALUES
('LY-2600001', 'Rawat Jalan', 150000),
('LY-2600002', 'Pemeriksaan Umum', 100000),
('LY-2600003', 'Pemeriksaan Anak', 175000),
('LY-2600004', 'Pemeriksaan Gigi', 200000),
('LY-2600005', 'Pemeriksaan Kulit', 180000);

-- 10. INSERT DATA KUNJUNGAN
INSERT INTO Kunjungan
(id_kunjungan, id_pasien, id_staf_admin, id_tenaga_medis,
 id_kunjungan_asal, tgl_kunjungan, keluhan_awal, status_pembayaran)
VALUES
('KJ-2600001', 'PL-2600001', 'PG-2600001', 'PG-2600006',
 NULL, '2026-10-01', 'Demam dan sakit kepala', 'Lunas'),
('KJ-2600002', 'PL-2600002', 'PG-2600002', 'PG-2600007',
 NULL, '2026-10-02', 'Batuk dan pilek', 'Lunas'),
('KJ-2600003', 'PL-2600003', 'PG-2600003', 'PG-2600008',
 NULL, '2026-10-03', 'Sakit gigi', 'Belum Lunas'),
('KJ-2600004', 'PL-2600004', 'PG-2600004', 'PG-2600009',
 NULL, '2026-10-04', 'Ruam dan gatal pada kulit', 'Lunas'),
('KJ-2600005', 'PL-2600005', 'PG-2600005', 'PG-2600010',
 NULL, '2026-10-05', 'Pusing dan badan lemas', 'Belum Lunas');


-- 11. INSERT DATA DETAIL_LAYANAN_KUNJUNGAN
INSERT INTO Detail_Layanan_Kunjungan
(id_kunjungan, id_layanan, subtotal_tarif)
VALUES
('KJ-2600001', 'LY-2600002', 100000),
('KJ-2600002', 'LY-2600003', 175000),
('KJ-2600003', 'LY-2600004', 200000),
('KJ-2600004', 'LY-2600005', 180000),
('KJ-2600005', 'LY-2600002', 100000);


-- 12. INSERT DATA REKAM_MEDIS
INSERT INTO Rekam_Medis
(id_kunjungan, id_tenaga_medis, diagnosa, tindakan_medis)
VALUES
('KJ-2600001', 'PG-2600006',
 'Demam akibat infeksi virus', 'Pemeriksaan umum dan pemberian obat'),
('KJ-2600002', 'PG-2600007',
 'Infeksi saluran pernapasan atas', 'Pemeriksaan dan terapi simptomatik'),
('KJ-2600003', 'PG-2600008',
 'Karies gigi', 'Pemeriksaan gigi dan pembersihan area gigi'),
('KJ-2600004', 'PG-2600009',
 'Dermatitis ringan', 'Pemeriksaan kulit dan pemberian terapi'),
('KJ-2600005', 'PG-2600010',
 'Kelelahan dan tekanan darah rendah', 'Pemeriksaan fisik dan edukasi kesehatan');


-- 13. INSERT DATA OBAT
INSERT INTO Obat
(id_obat, nama_obat, golongan_obat, satuan, harga_satuan, stok, tgl_kedaluwarsa)
VALUES
('OB-2600001', 'Paracetamol', 'Bebas', 'Tablet', 2000, 500, '2027-12-31'),
('OB-2600002', 'Amoxicillin', 'Keras', 'Kapsul', 3500, 300, '2027-10-31'),
('OB-2600003', 'Vitamin C', 'Bebas', 'Tablet', 1500, 400, '2028-03-31'),
('OB-2600004', 'Cetirizine', 'Bebas Terbatas', 'Tablet', 2500, 250, '2027-08-31'),
('OB-2600005', 'Antasida', 'Bebas', 'Tablet', 1800, 350, '2028-01-31');


-- 14. INSERT DATA RESEP_OBAT
INSERT INTO Resep_Obat
(id_resep, id_kunjungan, id_apoteker,
 tgl_resep, status_proses, status_penebusan)
VALUES
('RO-2600001', 'KJ-2600001', 'PG-2600011',
 '2026-10-01', 'Selesai', 'Sudah Ditebus'),
('RO-2600002', 'KJ-2600002', 'PG-2600012',
 '2026-10-02', 'Selesai', 'Sudah Ditebus'),
('RO-2600003', 'KJ-2600003', 'PG-2600013',
 '2026-10-03', 'Selesai', 'Sudah Ditebus'),
('RO-2600004', 'KJ-2600004', 'PG-2600014',
 '2026-10-04', 'Selesai', 'Sudah Ditebus'),
('RO-2600005', 'KJ-2600005', 'PG-2600015',
 '2026-10-05', 'Selesai', 'Sudah Ditebus');

-- 15. INSERT DATA DETAIL_RESEP_OBAT
INSERT INTO Detail_Resep_Obat
(id_resep, id_obat, jumlah, aturan_pakai, subtotal_harga)
VALUES
('RO-2600001', 'OB-2600001', 10, '3 kali sehari setelah makan', 20000),
('RO-2600002', 'OB-2600002', 10, '3 kali sehari sesuai resep dokter', 35000),
('RO-2600003', 'OB-2600003', 10, '1 kali sehari setelah makan', 15000),
('RO-2600004', 'OB-2600004', 10, '1 kali sehari', 25000),
('RO-2600005', 'OB-2600005', 10, '3 kali sehari setelah makan', 18000);


-- 16. INSERT DATA TAGIHAN_MEDIS
INSERT INTO Tagihan_Medis
(no_tagihan_medis, id_kunjungan, tgl_tagihan, total_biaya, status_pembayaran)
VALUES
('TM-2600001', 'KJ-2600001', '2026-10-01', 100000, 'Lunas'),
('TM-2600002', 'KJ-2600002', '2026-10-02', 175000, 'Lunas'),
('TM-2600003', 'KJ-2600003', '2026-10-03', 200000, 'Belum Lunas'),
('TM-2600004', 'KJ-2600004', '2026-10-04', 180000, 'Lunas'),
('TM-2600005', 'KJ-2600005', '2026-10-05', 100000, 'Belum Lunas');


-- 17. INSERT DATA TAGIHAN_OBAT
INSERT INTO Tagihan_Obat
(no_tagihan_obat, id_resep, id_pelanggan, tgl_penebusan,
 total_biaya, status_pembayaran)
VALUES
('TO-2600001', 'RO-2600001', 'PL-2600001', '2026-10-01', 20000, 'Lunas'),
('TO-2600002', 'RO-2600002', 'PL-2600002', '2026-10-02', 35000, 'Lunas'),
('TO-2600003', 'RO-2600003', 'PL-2600003', '2026-10-03', 15000, 'Belum Lunas'),
('TO-2600004', 'RO-2600004', 'PL-2600004', '2026-10-04', 25000, 'Belum Lunas'),
('TO-2600005', 'RO-2600005', 'PL-2600005', '2026-10-05', 18000, 'Belum Lunas');


-- 18. INSERT DATA PEMBAYARAN
INSERT INTO Pembayaran
(id_pembayaran, no_tagihan_medis, no_tagihan_obat,
 id_kasir, tgl_bayar, jumlah_bayar, metode_pembayaran)
VALUES
('BY-2600001', 'TM-2600001', NULL, 'PG-2600016',
 '2026-10-01', 100000, 'Tunai'),
('BY-2600002', NULL, 'TO-2600001', 'PG-2600017',
 '2026-10-01', 20000, 'QRIS'),
('BY-2600003', 'TM-2600002', NULL, 'PG-2600018',
 '2026-10-02', 175000, 'Transfer'),
('BY-2600004', NULL, 'TO-2600002', 'PG-2600019',
 '2026-10-02', 35000, 'Debit'),
('BY-2600005', 'TM-2600004', NULL, 'PG-2600020',
 '2026-10-04', 180000, 'Tunai');
