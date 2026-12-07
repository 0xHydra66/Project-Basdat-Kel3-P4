<?php
require_once __DIR__ . '/../../config/auth.php';
require_role('manajer');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('/manajer/layanan/'); }
$id = trim($_POST['id'] ?? '');
// ON DELETE CASCADE pada Detail_Layanan_Kunjungan akan menghapus rincian tagihan, jadi layanan yang pernah dipakai ditolak.
if ((int)scalar("SELECT COUNT(*) FROM detail_layanan_kunjungan WHERE id_layanan = ?", [$id]) > 0) {
    flash_set('danger', 'Tidak bisa dihapus: layanan ini sudah dipakai di kunjungan.');
} else {
    try { db()->prepare("DELETE FROM layanan_medis WHERE id_layanan = ?")->execute([$id]); flash_set('success', 'Layanan dihapus.'); }
    catch (PDOException $ex) { flash_set('danger', 'Gagal menghapus: ' . $ex->getMessage()); }
}
redirect('/manajer/layanan/');
