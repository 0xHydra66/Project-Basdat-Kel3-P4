<?php
require_once __DIR__ . '/../config/auth.php';
require_role('kasir');
$page_title = 'Dashboard Kasir';
$kartu = [
  ['receipt', 'Tagihan Medis Belum Lunas', scalar("SELECT COUNT(*) FROM tagihan_medis WHERE status_pembayaran = 'Belum Lunas'"), 'warn'],
  ['pill', 'Tagihan Obat Belum Lunas',  scalar("SELECT COUNT(*) FROM tagihan_obat WHERE status_pembayaran = 'Belum Lunas'"), 'warn'],
  ['card', 'Pembayaran Hari Ini',       scalar("SELECT COUNT(*) FROM pembayaran WHERE tgl_bayar = CURRENT_DATE"), ''],
];
require __DIR__ . '/../layout/header.php';
?>
<div class="grid">
<?php foreach ($kartu as [$ikon, $label, $nilai, $kelas]): ?>
  <div class="stat <?= $kelas ?>"><div class="ico"><?= icon($ikon, 20) ?></div><div><b><?= e($nilai) ?></b><span><?= e($label) ?></span></div></div>
<?php endforeach; ?>
</div>
<div class="card"><h3>Halo, <?= e($u['nama']) ?></h3>
<p class="muted">Lihat tagihan yang belum lunas dan catat pembayaran pelanggan.</p></div>
<?php require __DIR__ . '/../layout/footer.php'; ?>
