<?php
// dokter/hapus_rekam.php : hapus rekam medis (kunjungan kembali masuk antrean)
require_once __DIR__ . '/../config/auth.php';
require_role('dokter');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('/dokter/antrean.php'); }
$id = trim($_POST['id'] ?? '');
$me = current_user()['id'];

$st = db()->prepare("SELECT rm.id_kunjungan, ro.status_proses
    FROM kunjungan k JOIN rekam_medis rm ON rm.id_kunjungan = k.id_kunjungan
    LEFT JOIN resep_obat ro ON ro.id_kunjungan = rm.id_kunjungan
    WHERE k.id_kunjungan = ? AND k.id_tenaga_medis = ?");
$st->execute([$id, $me]);
$r = $st->fetch();

if (!$r) {
    flash_set('danger', 'Rekam medis tidak ditemukan.');
} elseif ($r['status_proses'] !== null && trim($r['status_proses']) !== 'Menunggu') {
    flash_set('danger', 'Tidak bisa dihapus: resep sudah diproses apoteker.');
} else {
    try {
        db()->prepare("DELETE FROM rekam_medis WHERE id_kunjungan = ?")->execute([$r['id_kunjungan']]);  // resep Menunggu ikut terhapus (CASCADE)
        flash_set('success', 'Rekam medis dihapus. Kunjungan kembali ke antrean.');
    } catch (PDOException $ex) {
        flash_set('danger', 'Gagal menghapus: ' . $ex->getMessage());
    }
}
redirect('/dokter/antrean.php');
