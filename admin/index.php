<?php
require_once __DIR__ . '/../config/auth.php';
require_role('admin');
$page_title = 'Dashboard Staf Administrasi';
$kartu = [
  ['users', 'Total Pelanggan',      scalar("SELECT COUNT(*) FROM pelanggan"), ''],
  ['stethoscope', 'Total Pasien',         scalar("SELECT COUNT(*) FROM pasien"), ''],
  ['clipboard', 'Kunjungan Hari Ini',   scalar("SELECT COUNT(*) FROM kunjungan WHERE tgl_kunjungan = CURRENT_DATE"), ''],
];
require __DIR__ . '/../layout/header.php';
?>
<div class="grid">
<?php foreach ($kartu as [$ikon, $label, $nilai, $kelas]): ?>
  <div class="stat <?= $kelas ?>"><div class="ico"><?= icon($ikon, 20) ?></div><div><b><?= e($nilai) ?></b><span><?= e($label) ?></span></div></div>
<?php endforeach; ?>
</div>
<div class="card"><h3>Halo, <?= e($u['nama']) ?></h3>
<p class="muted">Daftarkan pelanggan/pasien baru, lalu buat kunjungan ke dokter yang bertugas.</p>
<a class="btn" href="<?= BASE_URL ?>/admin/pelanggan/create.php">+ Pelanggan Baru</a>
<a class="btn btn-outline" href="<?= BASE_URL ?>/admin/kunjungan/create.php">+ Kunjungan Baru</a></div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
