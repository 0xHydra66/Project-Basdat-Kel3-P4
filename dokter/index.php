<?php
require_once __DIR__ . '/../config/auth.php';
require_role('dokter');
$page_title = 'Dashboard Dokter';
$me = current_user()['id'];

$antrean = scalar("SELECT COUNT(*) FROM kunjungan k WHERE k.id_tenaga_medis = ? AND k.tgl_kunjungan = CURRENT_DATE
                   AND NOT EXISTS (SELECT 1 FROM rekam_medis r WHERE r.id_kunjungan = k.id_kunjungan)", [$me]);
$selesai = scalar("SELECT COUNT(*) FROM rekam_medis WHERE id_tenaga_medis = ?", [$me]);
$kartu = [
  ['stethoscope', 'Antrean Pasien Hari Ini', $antrean, 'warn'],
  ['folder', 'Rekam Medis yang Saya Buat', $selesai, ''],
];
require __DIR__ . '/../layout/header.php';
?>
<div class="grid">
<?php foreach ($kartu as [$ikon, $label, $nilai, $kelas]): ?>
  <div class="stat <?= $kelas ?>"><div class="ico"><?= icon($ikon, 20) ?></div><div><b><?= e($nilai) ?></b><span><?= e($label) ?></span></div></div>
<?php endforeach; ?>
</div>
<div class="card"><h3>Selamat bertugas, <?= e($u['nama']) ?></h3>
<p class="muted">Buka menu Antrean & Riwayat Pasien untuk mulai memeriksa.</p>
<a class="btn" href="<?= BASE_URL ?>/dokter/antrean.php">Buka Antrean</a></div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
