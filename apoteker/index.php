<?php
require_once __DIR__ . '/../config/auth.php';
require_role('apoteker');
$page_title = 'Dashboard Apoteker';
$kartu = [
  ['inbox', 'Resep Menunggu',       scalar("SELECT COUNT(*) FROM resep_obat WHERE status_proses = 'Menunggu'"), 'warn'],
  ['pill', 'Jenis Obat',           scalar("SELECT COUNT(*) FROM obat"), ''],
  ['alert', 'Stok Menipis (≤300)',  scalar("SELECT COUNT(*) FROM obat WHERE stok <= 300"), 'warn'],
  ['clock', 'Kedaluwarsa ≤ 90 hari', scalar("SELECT COUNT(*) FROM obat WHERE tgl_kedaluwarsa <= CURRENT_DATE + 90"), 'danger'],
];
require __DIR__ . '/../layout/header.php';
?>
<div class="grid">
<?php foreach ($kartu as [$ikon, $label, $nilai, $kelas]): ?>
  <div class="stat <?= $kelas ?>"><div class="ico"><?= icon($ikon, 20) ?></div><div><b><?= e($nilai) ?></b><span><?= e($label) ?></span></div></div>
<?php endforeach; ?>
</div>
<div class="card"><h3>Halo, <?= e($u['nama']) ?></h3>
<p class="muted">Kelola stok obat, proses antrean resep, atau layani penjualan obat langsung.</p></div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
