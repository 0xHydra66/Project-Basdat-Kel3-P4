<?php
// kasir/pembayaran_hapus.php : batalkan pembayaran -> tagihan (dan kunjungan) kembali Belum Lunas
require_once __DIR__ . '/../config/auth.php';
require_role('kasir');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirect('/kasir/riwayat.php'); }
$id  = trim($_POST['id'] ?? '');
$pdo = db();
try {
    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT no_tagihan_medis, no_tagihan_obat FROM pembayaran WHERE id_pembayaran = ? FOR UPDATE");
    $st->execute([$id]);
    $b = $st->fetch();
    if (!$b) { throw new RuntimeException('Pembayaran tidak ditemukan.'); }

    $pdo->prepare("DELETE FROM pembayaran WHERE id_pembayaran = ?")->execute([$id]);

    if ($b['no_tagihan_medis']) {
        $sisa = (int)scalar("SELECT COUNT(*) FROM pembayaran WHERE no_tagihan_medis = ?", [$b['no_tagihan_medis']]);
        if ($sisa === 0) {
            $pdo->prepare("UPDATE tagihan_medis SET status_pembayaran = 'Belum Lunas' WHERE no_tagihan_medis = ?")->execute([$b['no_tagihan_medis']]);
            $pdo->prepare("UPDATE kunjungan SET status_pembayaran = 'Belum Lunas'
                           WHERE id_kunjungan = (SELECT id_kunjungan FROM tagihan_medis WHERE no_tagihan_medis = ?)")->execute([$b['no_tagihan_medis']]);
        }
    } else {
        $sisa = (int)scalar("SELECT COUNT(*) FROM pembayaran WHERE no_tagihan_obat = ?", [$b['no_tagihan_obat']]);
        if ($sisa === 0) {
            $pdo->prepare("UPDATE tagihan_obat SET status_pembayaran = 'Belum Lunas' WHERE no_tagihan_obat = ?")->execute([$b['no_tagihan_obat']]);
        }
    }
    $pdo->commit();
    flash_set('success', "Pembayaran $id dibatalkan. Tagihan kembali Belum Lunas.");
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash_set('danger', 'Gagal membatalkan: ' . $ex->getMessage());
}
redirect('/kasir/riwayat.php');
