<?php
// admin/pelanggan/delete.php : hapus pelanggan (hanya lewat POST, konfirmasi dilakukan di JS)
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('/admin/pelanggan/'); }
$id  = trim($_POST['id'] ?? '');
$pdo = db();

// Karena FK memakai ON DELETE CASCADE, hapus pelanggan akan ikut menghapus riwayatnya.
// Supaya aman, hanya pelanggan TANPA riwayat transaksi yang boleh dihapus.
$pakai = (int)scalar("SELECT (SELECT COUNT(*) FROM kunjungan WHERE id_pasien = ?)
                          + (SELECT COUNT(*) FROM resep_obat WHERE id_pelanggan = ?)
                          + (SELECT COUNT(*) FROM tagihan_obat WHERE id_pelanggan = ?)", [$id, $id, $id]);
if ($pakai > 0) {
    flash_set('danger', 'Tidak bisa dihapus: pelanggan ini sudah punya riwayat kunjungan/resep/tagihan.');
    redirect('/admin/pelanggan/');
}
try {
    $pdo->prepare("DELETE FROM pelanggan WHERE id_pelanggan = ?")->execute([$id]);
    flash_set('success', 'Pelanggan berhasil dihapus.');
} catch (PDOException $ex) {
    flash_set('danger', 'Gagal menghapus: ' . $ex->getMessage());
}
redirect('/admin/pelanggan/');
