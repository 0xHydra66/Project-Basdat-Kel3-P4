<?php
// manajer/pegawai/delete.php : hapus pegawai yang belum punya riwayat transaksi
require_once __DIR__ . '/../../config/auth.php';
require_role('manajer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('/manajer/pegawai/'); }
$id = trim($_POST['id'] ?? '');

// FK subclass -> transaksi memakai ON DELETE CASCADE, jadi tanpa cek ini kunjungan/rekam medis/pembayaran ikut hilang.
$pakai = (int)scalar("SELECT (SELECT COUNT(*) FROM kunjungan WHERE id_staf_admin = ? OR id_tenaga_medis = ?)
                          + (SELECT COUNT(*) FROM rekam_medis WHERE id_tenaga_medis = ?)
                          + (SELECT COUNT(*) FROM resep_obat WHERE id_apoteker = ?)
                          + (SELECT COUNT(*) FROM pembayaran WHERE id_kasir = ?)", [$id, $id, $id, $id, $id]);
if ($pakai > 0) {
    flash_set('danger', 'Tidak bisa dihapus: pegawai ini sudah tercatat di transaksi (kunjungan/rekam medis/resep/pembayaran).');
} else {
    try {
        db()->prepare("DELETE FROM pegawai WHERE id_pegawai = ?")->execute([$id]);   // subclass & jadwal ikut terhapus
        flash_set('success', 'Pegawai berhasil dihapus.');
    } catch (PDOException $ex) {
        flash_set('danger', 'Gagal menghapus: ' . $ex->getMessage());
    }
}
redirect('/manajer/pegawai/');
