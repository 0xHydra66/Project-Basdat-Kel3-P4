<?php
// admin/kunjungan/delete.php : hapus kunjungan salah input (belum diperiksa & belum lunas)
require_once __DIR__ . '/../../config/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('/admin/kunjungan/'); }
$id = trim($_POST['id'] ?? '');

$st = db()->prepare("SELECT status_pembayaran FROM kunjungan WHERE id_kunjungan = ?");
$st->execute([$id]);
$status = $st->fetchColumn();
if ($status === false) {
    flash_set('danger', 'Kunjungan tidak ditemukan.');
} elseif ((int)scalar("SELECT COUNT(*) FROM rekam_medis WHERE id_kunjungan = ?", [$id]) > 0) {
    flash_set('danger', 'Tidak bisa dihapus: kunjungan sudah diperiksa dokter (punya rekam medis).');
} elseif (trim($status) !== 'Belum Lunas') {
    flash_set('danger', 'Tidak bisa dihapus: kunjungan sudah lunas/dibatalkan.');
} else {
    try {
        // Detail layanan & tagihan medis ikut terhapus (ON DELETE CASCADE)
        db()->prepare("DELETE FROM kunjungan WHERE id_kunjungan = ?")->execute([$id]);
        flash_set('success', "Kunjungan $id berhasil dihapus.");
    } catch (PDOException $ex) {
        flash_set('danger', 'Gagal menghapus: ' . $ex->getMessage());
    }
}
redirect('/admin/kunjungan/');
